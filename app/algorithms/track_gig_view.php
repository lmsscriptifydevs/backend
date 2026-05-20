<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { exit(http_response_code(200)); }

$jsonFile = 'grapetask_analytics.json';

// --- NAYA LOGIC: Specific Gig Details Check (GET Request) ---
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['details'])) {
    $gig_id = $_GET['details'];

    if (!file_exists($jsonFile)) {
        exit(json_encode(["success" => false, "message" => "No data available yet."]));
    }

    $db = json_decode(file_get_contents($jsonFile), true);

    if (isset($db[$gig_id])) {
        // Sirf us specific gig ka data return karein
        echo json_encode([
            "success" => true,
            "data" => $db[$gig_id]
        ], JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["success" => false, "message" => "Gig ID $gig_id not found."]);
    }
    exit; // Request yahan khatam
}


// --- PURANA LOGIC: Tracking (POST Request) ---
$rawData = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($rawData['_token'])) {
        exit(json_encode(["success" => false, "message" => "Unauthorized"]));
    }

    // 1. Decode Secure Data
    $decoded = json_decode(base64_decode($rawData['_token']), true);
    $v_id = $decoded['a']; // Viewer
    $s_id = $decoded['b']; // Seller
    $g_id = $decoded['c']; // Gig

    // 2. Load DB
    $db = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];

    // 3. Initialize Gig Entry
    if (!isset($db[$g_id])) {
        $db[$g_id] = [
            "gig_id" => (int)$g_id,
            "seller_id" => (int)$s_id,
            "total_impressions" => 0,
            "total_reach" => 0,
            "unique_viewers" => []
        ];
    }

    // 4. COUNTING LOGIC
    $db[$g_id]['total_impressions'] += 1;

    if (!in_array($v_id, $db[$g_id]['unique_viewers'])) {
        $db[$g_id]['total_reach'] += 1;
        $db[$g_id]['unique_viewers'][] = $v_id;
    }

    // 5. Save Back to JSON
    file_put_contents($jsonFile, json_encode($db, JSON_PRETTY_PRINT));

    echo json_encode([
        "success" => true,
        "current_impressions" => $db[$g_id]['total_impressions'],
        "current_reach" => $db[$g_id]['total_reach']
    ]);
}
?>