<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DeadlineExtensionRequest;
use App\Models\Order;

$order = Order::find(404);
if ($order) {
    echo "Order 404 details:\n";
    echo "Seller ID: " . $order->seller_id . "\n";
    echo "Deadline extensions count: " . $order->deadline_extensions_count . "\n";
    echo "Pending deadline extension: " . json_encode($order->pending_deadline_extension) . "\n";
} else {
    echo "Order 404 not found.\n";
}

$requests = DeadlineExtensionRequest::where('order_id', 404)->get();
echo "Requests count: " . $requests->count() . "\n";
foreach ($requests as $r) {
    echo "Request ID: {$r->id}, status: {$r->status}, extra_days: {$r->extra_days}, reason: {$r->reason}\n";
}
