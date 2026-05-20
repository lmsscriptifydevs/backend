
<?php
// Errors show karne ke liye (Production mein inko hata dein)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// JSON response set karna
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 

$host     = 'localhost';
$dbname   = 'grapetask_u110871791';
$username = 'grapetask_u110871791';
$password = 'TwCzX7qsJfV45jw@';
try {
    // PDO Connection establish karna
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // URL parameter check karna
    if (!isset($_GET['user']) || empty($_GET['user'])) {
        http_response_code(400);
        echo json_encode(['status' => false, 'message' => 'Please provide a user parameter (id, email, or user_name).']);
        exit;
    }

    $userInput = $_GET['user'];
    
    // Determine input type
    $column = 'user_name';
    if (filter_var($userInput, FILTER_VALIDATE_EMAIL)) {
        $column = 'email';
    } elseif (is_numeric($userInput)) {
        $column = 'id';
    }

    // 1. Target User (Expert/Seller) fetch karna
    $stmtUser = $pdo->prepare("SELECT id, fname, lname, email FROM users WHERE $column = :input LIMIT 1");
    $stmtUser->execute(['input' => $userInput]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(['status' => false, 'message' => 'User not found.']);
        exit;
    }

    $userId = $user['id'];

    // 2. Expert ke saare successful orders aur clients ka data ek sath nikalna
    $query = "
        SELECT 
            o.id as order_id, 
            o.price, 
            o.status, 
            o.created_at as order_date,
            u.id as client_id, 
            u.fname, 
            u.lname, 
            u.email, 
            u.image
        FROM orders o
        JOIN users u ON o.client_id = u.id
        WHERE (o.expert_id = :user_id OR o.seller_id = :user_id) 
          AND o.client_id IS NOT NULL
          AND o.status IN ('completed', 'delivered')
        ORDER BY o.created_at DESC
    ";

    $stmtOrders = $pdo->prepare($query);
    $stmtOrders->execute(['user_id' => $userId]);
    $allOrders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);

    // 3. PHP mein Data ko Client ke hisaab se Group karna
    $clientsData = [];
    foreach ($allOrders as $row) {
        $clientId = $row['client_id'];
        
        // Agar client array mein nahi hai toh pehle usay add karo
        if (!isset($clientsData[$clientId])) {
            $clientsData[$clientId] = [
                'id' => $clientId,
                'name' => trim($row['fname'] . ' ' . $row['lname']),
                'email' => $row['email'],
                'image' => $row['image'],
                'total_orders' => 0,
                'orders_list' => [] // Orders ki khali list
            ];
        }
        
        // Order ko is client ki list mein daal do
        $clientsData[$clientId]['orders_list'][] = [
            'order_id' => $row['order_id'],
            'price' => $row['price'],
            'status' => $row['status'],
            'order_date' => $row['order_date']
        ];
        
        // Client ke total orders mein izafa (increment)
        $clientsData[$clientId]['total_orders']++;
    }

    // 4. Sirf un clients ko filter karna jinhone 1 se zyada orders diye hain (Repeat Clients)
    $repeatClientsList = [];
    foreach ($clientsData as $client) {
        if ($client['total_orders'] > 1) {
            $repeatClientsList[] = $client;
        }
    }

    // JSON Response bhejna
    http_response_code(200);
    echo json_encode([
        'status' => true,
        'message' => 'Repeat clients and their orders fetched successfully.',
        'data' => [
            'user' => [
                'id' => $user['id'],
                'name' => trim($user['fname'] . ' ' . $user['lname']),
                'email' => $user['email']
            ],
            'repeat_clients_count' => count($repeatClientsList),
            'repeat_clients_list' => array_values($repeatClientsList) // Clean array return karne ke liye
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>