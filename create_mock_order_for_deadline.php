<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Users;
use App\Models\Gig;
use App\Models\Offer;
use App\Models\Order;

$clientEmail = 'rohitkumarng6@gmail.com';
$bdEmail = 'sk5590964@gmail.com';
$expertEmail = 'rajgraphics315@gmail.com';

$client = Users::where('email', $clientEmail)->first();
$bd = Users::where('email', $bdEmail)->first();
$expert = Users::where('email', $expertEmail)->first();

if (!$client || !$bd || !$expert) {
    echo "❌ Could not find all users. Please check the emails.\n";
    if (!$client) echo "Missing Client.\n";
    if (!$bd) echo "Missing BD.\n";
    if (!$expert) echo "Missing Expert.\n";
    exit;
}

// Find a gig for the expert
$gig = Gig::where('user_id', $expert->id)->first();
if (!$gig) {
    // Create a dummy gig if expert has none
    $gig = Gig::create([
        'user_id' => $expert->id,
        'title' => 'Mock Gig for Deadline Extension Test',
        'description' => 'Testing extensions',
        'status' => 'approved'
    ]);
}

// Create a mock offer
$offer = Offer::create([
    'buyer_id' => $client->id,
    'expert_id' => $expert->id,
    'gig_id' => $gig->id,
    'description' => 'Mock offer for testing deadline system',
    'price' => 50,
    'status' => 'accepted',
    'date' => \Carbon\Carbon::now()->subDays(1)->format('Y-m-d H:i:s'), // Make it somewhat near or past deadline
]);

// Create the active mock order
$order = Order::create([
    'offer_id' => $offer->id,
    'client_id' => $client->id,
    'seller_id' => $expert->id,
    'bd_id' => $bd->id,
    'gig_id' => $gig->id,
    'price' => 50,
    'status' => 'active', // Active so extensions can be tested
    'deadline_extensions_count' => 0,
    'deadline_extended_by_days' => 0,
]);

echo "✅ Mock Order Created Successfully!\n";
echo "Order ID: " . $order->id . "\n";
echo "Offer ID: " . $offer->id . "\n";
echo "Expert: " . $expert->fname . "\n";
echo "BD: " . $bd->fname . "\n";
echo "Client: " . $client->fname . "\n";
echo "Status: " . $order->status . "\n";
echo "Base Deadline Date: " . $offer->date . "\n";
