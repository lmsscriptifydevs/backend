<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Users;
use App\Models\Order;
use App\Http\Controllers\OrderController;
use Illuminate\Http\Request;

$user = Users::find(1001);
auth()->login($user);

// Clean up existing requests for order 404
\App\Models\DeadlineExtensionRequest::where('order_id', 404)->delete();

$request = Request::create('/api/order/deadline-extension/request', 'POST', [
    'order_id' => 404,
    'extra_days' => '5',
    'reason' => '', // Empty to trigger validation fail
]);

$controller = app(OrderController::class);
try {
    $response = $controller->requestDeadlineExtension($request);
    echo "Response status: " . $response->getStatusCode() . "\n";
    echo "Response content: " . $response->getContent() . "\n";
} catch (\Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
