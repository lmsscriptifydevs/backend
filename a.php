<?php
// ============================================================
//  Z.ai to OpenAI Proxy (Compatibility Fix - No Crash)
//  Focus: Stability & Compatibility
// ============================================================
error_reporting(0);
ini_set('display_errors', 0);
ini_set('max_execution_time', 300); // Reduced timeout for safety

// CORS Headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Handle Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { 
    http_response_code(200); 
    exit(); 
}

// Handle Models List (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') { 
    header('Content-Type: application/json');
    echo json_encode(["object" => "list", "data" => [["id" => "glm-4.7", "object" => "model", "created" => time(), "owned_by" => "z.ai"]]]);
    exit();
}

define('TOKEN_FILE', __DIR__ . '/zai_session.json');
define('COOKIE_FILE', __DIR__ . '/zai_cookies.txt');
define('BASE_URL', 'https://chat.z.ai');

// Standard Chrome UA (Safe for all servers)
define('UA', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');

function uuid() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0x0fff)|0x4000, mt_rand(0,0x3fff)|0x8000, mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff));
}

// Safe Curl Function (Removed HTTP/2 forcing to prevent crashes)
function zai_curl_basic($url, $method = 'GET', $data = null) {
    $ch = curl_init();
    $headers = [
        'Accept: application/json, text/plain, */*', 
        'Content-Type: application/json',
        'Accept-Language: en-US,en;q=0.9',
        'Origin: ' . BASE_URL, 
        'Referer: ' . BASE_URL . '/', 
        'User-Agent: ' . UA
    ];
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url, 
        CURLOPT_RETURNTRANSFER => true, 
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false, 
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_COOKIEJAR => COOKIE_FILE, 
        CURLOPT_COOKIEFILE => COOKIE_FILE,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_ENCODING => '', 
        // FIX: Added Timeouts to prevent "Failed to fetch" hangs
        CURLOPT_TIMEOUT => 60, 
        CURLOPT_CONNECTTIMEOUT => 30
    ]);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($data) ? $data : json_encode($data));
    }
    
    $raw = curl_exec($ch);
    
    // Check for Curl Errors
    if (curl_errno($ch)) {
        // Silent fail, return false to let session retry
        curl_close($ch);
        return false;
    }
    
    curl_close($ch);
    return json_decode($raw, true);
}

function init_zai_session() {
    // Reset Cookies
    if (file_exists(COOKIE_FILE)) @unlink(COOKIE_FILE);
    file_put_contents(COOKIE_FILE, '');
    
    // Step 1: Visit Homepage
    $ch = curl_init(BASE_URL . '/');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER=>true, 
        CURLOPT_COOKIEJAR=>COOKIE_FILE, 
        CURLOPT_SSL_VERIFYPEER=>false, 
        CURLOPT_USERAGENT=>UA,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true
    ]);
    curl_exec($ch); 
    curl_close($ch);
    usleep(200000); // Short delay
    
    // Step 2: Get Auth Token
    $d = zai_curl_basic(BASE_URL . '/api/v1/auths/');
    if (!isset($d['token'])) return false;
    
    // Step 3: Create Chat Session
    $mid = uuid();
    $body = ['chat' => [
        'id' => '', 'title' => 'Cline Agent Session', 'models' => ['glm-4.7'], 'params' => (object)[],
        'history' => ['messages' => [$mid => ['id' => $mid, 'parentId' => null, 'childrenIds' => [], 'role' => 'user', 'content' => 'init', 'timestamp' => time(), 'models' => ['glm-4.7']]], 'currentId' => $mid],
        'features' => [], 
        'enable_thinking' => false, 'message_version' => 1, 'timestamp' => (int)(microtime(true)*1000), 'type' => 'default', 'auto_web_search' => false
    ]];
    
    $c = zai_curl_basic(BASE_URL . '/api/v1/chats/new', 'POST', $body);
    if (isset($c['id'])) {
        $session = ['token' => $d['token'], 'chat_id' => $c['id'], 'user_id' => $d['id'], 'time' => time()];
        file_put_contents(TOKEN_FILE, json_encode($session));
        return $session;
    }
    return false;
}

// ==========================================
// 1. READ INPUT
// ==========================================
 $inputData = file_get_contents('php://input');
 $request = json_decode($inputData, true);

if (empty($request['messages'])) {
    http_response_code(400); exit(json_encode(["error" => ["message" => "No messages provided."]]));
}

 $fullPrompt = "";
foreach ($request['messages'] as $msg) {
    $role = strtoupper($msg['role']);
    $content = is_array($msg['content']) ? json_encode($msg['content']) : $msg['content'];
    $fullPrompt .= "[$role]:\n$content\n\n";
}

// Manage Session
 $session = file_exists(TOKEN_FILE) ? json_decode(file_get_contents(TOKEN_FILE), true) : null;
if (!$session || (time() - $session['time']) > 1800) {
    $session = init_zai_session();
}

if (!$session) {
    http_response_code(500); exit(json_encode(["error" => ["message" => "Failed to initialize Z.ai session (Blocked or Network Error)."]]));
}

// ==========================================
// 2. PREPARE REQUEST
// ==========================================
 $msgId = uuid();
 $ts = (int)(microtime(true) * 1000);

 $urlParams = http_build_query([
    'timestamp' => $ts, 
    'requestId' => uuid(), 
    'user_id' => $session['user_id'], 
    'version' => '0.0.1', 
    'platform' => 'web',
    'language' => 'en-US', 
    'timezone' => 'Asia/Karachi'
]);

 $payload = [
    'stream' => true, 
    'model' => 'glm-4.7',
    'messages' => [['role' => 'user', 'content' => $fullPrompt]],
    'chat_id' => $session['chat_id'], 
    'id' => uuid(), 
    'current_user_message_id' => $msgId
];

 $json_payload = json_encode($payload);

// ==========================================
// 3. STREAM REQUEST
// ==========================================
 $ch = curl_init(BASE_URL . '/api/v2/chat/completions?' . $urlParams);

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $json_payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_FOLLOWLOCATION => true, 
    CURLOPT_POSTREDIR => 3, 
    CURLOPT_COOKIEFILE => COOKIE_FILE,
    CURLOPT_WRITEFUNCTION => function($ch, $chunk) {
        echo $chunk;
        ob_flush(); flush();
        return strlen($chunk);
    },
    CURLOPT_TIMEOUT => 120, // Allow 2 minutes for generation
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $session['token'],
        'Content-Type: application/json',
        'Accept: text/event-stream',
        'Accept-Language: en-US,en;q=0.9',
        'Origin: ' . BASE_URL, 
        'Referer: ' . BASE_URL . '/', 
        'User-Agent: ' . UA
    ]
]);

// Execute
 $result = curl_exec($ch);

// Check for Curl errors at the end
if (curl_errno($ch)) {
    // If streaming hasn't started headers yet, we can send error
    if (!headers_sent()) {
        http_response_code(500);
        echo json_encode(["error" => ["message" => "Curl Error: " . curl_error($ch)]]);
    }
}
curl_close($ch);

// Ensure DONE is sent if stream was successful
if ($result !== false) {
    echo "data: [DONE]\n\n";
    ob_flush(); flush();
}
?>