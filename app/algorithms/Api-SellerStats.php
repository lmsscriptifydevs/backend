<?php
// Errors show karne ke liye (Production mein inko hata dein)
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// ─── Database Connection ─────────────────────────────
$host     = 'localhost';
$dbname   = 'grapetask_u110871791';
$username = 'grapetask_u110871791';
$password = 'TwCzX7qsJfV45jw@';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// ─── Input validation ────────────────────────────────
$seller_id = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;

if (!$seller_id) {
    echo json_encode(['success' => false, 'error' => 'seller_id parameter is required']);
    exit;
}

// ─── 1. Check if Seller Exists ───────────────────────
$check = $pdo->prepare("SELECT id, fname, lname, user_name FROM users WHERE id = ?");
$check->execute([$seller_id]);
$seller = $check->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    echo json_encode(['success' => false, 'error' => 'Seller not found']);
    exit;
}

// ════════════════════════════════════════════════════
// METRIC 1 — RESPONSE RATE (Based on `messages` table)
// ════════════════════════════════════════════════════
$response_query = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT incoming.conversation_id) AS total_received,
        COUNT(DISTINCT CASE WHEN reply.id IS NOT NULL THEN incoming.conversation_id END) AS total_replied
    FROM messages AS incoming
    LEFT JOIN messages AS reply 
        ON reply.conversation_id = incoming.conversation_id 
        AND reply.sender_id = :seller_reply 
        AND reply.created_at > incoming.created_at
    WHERE incoming.receiver_id = :seller_recv 
      AND incoming.sender_id != :seller_skip
");

$response_query->execute([
    ':seller_reply' => $seller_id,
    ':seller_recv'  => $seller_id,
    ':seller_skip'  => $seller_id,
]);

$response_data  = $response_query->fetch(PDO::FETCH_ASSOC);
$total_received = (int)($response_data['total_received'] ?? 0);
$total_replied  = (int)($response_data['total_replied']  ?? 0);

$response_rate = $total_received > 0 ? round(($total_replied / $total_received) * 100, 1) : 0;

// Label logic
if ($response_rate >= 90)      $response_label = 'Excellent';
elseif ($response_rate >= 70)  $response_label = 'Good';
elseif ($response_rate >= 50)  $response_label = 'Average';
else                           $response_label = 'Needs improvement';


// ════════════════════════════════════════════════════
// METRIC 2 — AVG DELIVERY TIME (Based on `orders` table)
// ════════════════════════════════════════════════════
$delivery_query = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_delivered,
        ROUND(AVG(TIMESTAMPDIFF(HOUR, created_at, delivered_at) / 24.0), 1) AS avg_days,
        MIN(TIMESTAMPDIFF(HOUR, created_at, delivered_at) / 24.0) AS fastest_days,
        MAX(TIMESTAMPDIFF(HOUR, created_at, delivered_at) / 24.0) AS slowest_days
    FROM orders 
    WHERE (expert_id = :seller_id OR seller_id = :seller_id2)
      AND status IN ('completed', 'delivered')
      AND delivered_at IS NOT NULL 
      AND delivered_at > created_at
");

$delivery_query->execute([
    ':seller_id'  => $seller_id,
    ':seller_id2' => $seller_id
]);
$delivery_data   = $delivery_query->fetch(PDO::FETCH_ASSOC);

$avg_days        = (float)($delivery_data['avg_days']      ?? 0);
$fastest_days    = (float)($delivery_data['fastest_days']  ?? 0);
$slowest_days    = (float)($delivery_data['slowest_days']  ?? 0);
$total_delivered = (int)($delivery_data['total_delivered'] ?? 0);

if ($avg_days < 1) {
    $delivery_display = round($avg_days * 24) . ' hours';
} elseif ($avg_days == 1) {
    $delivery_display = '1 day';
} else {
    $delivery_display = $avg_days . ' days';
}


// ════════════════════════════════════════════════════
// METRIC 3 — REPEAT CLIENTS (Based on `orders` table)
// ════════════════════════════════════════════════════
$repeat_query = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT client_id) AS total_unique_clients,
        SUM(CASE WHEN order_count > 1 THEN 1 ELSE 0 END) AS repeat_client_count
    FROM (
        SELECT client_id, COUNT(id) AS order_count
        FROM orders
        WHERE (expert_id = :seller_id OR seller_id = :seller_id2)
          AND status IN ('completed', 'delivered')
          AND client_id IS NOT NULL
        GROUP BY client_id
    ) AS client_orders
");

$repeat_query->execute([
    ':seller_id'  => $seller_id,
    ':seller_id2' => $seller_id
]);
$repeat_data = $repeat_query->fetch(PDO::FETCH_ASSOC);

$total_unique_clients = (int)($repeat_data['total_unique_clients'] ?? 0);
$repeat_client_count  = (int)($repeat_data['repeat_client_count']  ?? 0);

$repeat_rate = $total_unique_clients > 0 ? round(($repeat_client_count / $total_unique_clients) * 100, 1) : 0;

// Repeat Clients Detailed List (Top 10)
$repeat_list_query = $pdo->prepare("
    SELECT 
        u.id, 
        CONCAT(u.fname, ' ', u.lname) AS client_name, 
        u.image,
        COUNT(o.id) AS total_orders,
        MAX(o.created_at) AS last_order_date,
        SUM(CAST(o.price AS DECIMAL(10,2))) AS total_spent
    FROM orders o
    JOIN users u ON u.id = o.client_id
    WHERE (o.expert_id = :seller_id OR o.seller_id = :seller_id2)
      AND o.status IN ('completed', 'delivered')
      AND o.client_id IS NOT NULL
    GROUP BY o.client_id
    HAVING COUNT(o.id) > 1
    ORDER BY COUNT(o.id) DESC
    LIMIT 10
");

$repeat_list_query->execute([
    ':seller_id'  => $seller_id,
    ':seller_id2' => $seller_id
]);
$repeat_clients_list = $repeat_list_query->fetchAll(PDO::FETCH_ASSOC);

// ════════════════════════════════════════════════════
// FINAL JSON OUTPUT
// ════════════════════════════════════════════════════
echo json_encode([
    'success'   => true,
    'seller_id' => $seller_id,
    'seller'    => [
        'name'      => trim($seller['fname'] . ' ' . $seller['lname']),
        'user_name' => $seller['user_name']
    ],
    'response_rate' => [
        'percentage'     => $response_rate,
        'label'          => $response_label,
        'total_received' => $total_received,
        'total_replied'  => $total_replied,
        'display'        => $response_rate . '%'
    ],
    'avg_delivery_time' => [
        'avg_days'        => $avg_days,
        'display'         => $delivery_display,
        'fastest_days'    => round($fastest_days, 1),
        'slowest_days'    => round($slowest_days, 1),
        'total_delivered' => $total_delivered
    ],
    'repeat_clients' => [
        'count'         => $repeat_client_count,
        'total_clients' => $total_unique_clients,
        'repeat_rate'   => $repeat_rate,
        'display'       => $repeat_client_count . ' repeat clients',
        'list'          => $repeat_clients_list
    ]
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>