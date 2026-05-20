<?php

namespace App\Http\Controllers;

use App\Models\Gig;
use App\Models\Gigpackage;
use App\Models\BuyerRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Users;
use App\Models\Bid;
use App\Models\JobInvitation;
use Illuminate\Http\Request;
use App\Notifications\MyNotification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Exception;
use App\Services\EscrowService;
use Illuminate\Support\Facades\View;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use App\Models\Rating;
use App\Services\OrderService;
use App\Notifications\OrderCompletedNotification;
use App\Notifications\NewOrderNotification;
use App\Notifications\PaymentVerifiedNotification;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\RevisionRequestedNotification;
use App\Notifications\ExpertJobInvitationNotification;
use App\Notifications\ExpertInvitationResponseNotification;
use App\Notifications\WorkSubmittedNotification;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    // ═══════════════════════════════════════════════════════════════
    //  EMAIL HELPER — Reusable branded HTML email sender
    //  Usage: $this->sendEmail($to, $subject, $heading, $body, $btnText, $btnUrl, $color)
    // ═══════════════════════════════════════════════════════════════
    private function sendEmail(
        string $toEmail,
        string $toName,
        string $subject,
        string $heading,
        string $bodyHtml,
        string $btnText   = '',
        string $btnUrl    = '',
        string $accentColor = '#f0591f'
    ): void {
        try {
            $btn = '';
            if ($btnText && $btnUrl) {
                $btn = "
                <div style='text-align:center;margin:32px 0;'>
                    <a href='{$btnUrl}'
                       style='background:{$accentColor};color:#ffffff;padding:14px 32px;
                              text-decoration:none;border-radius:8px;font-weight:700;
                              font-size:15px;letter-spacing:0.5px;display:inline-block;'>
                        {$btnText}
                    </a>
                </div>";
            }

            $html = "
<!DOCTYPE html>
<html lang='en'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width,initial-scale=1.0'>
<title>{$subject}</title>
</head>
<body style='margin:0;padding:0;background:#020617;font-family:\"Segoe UI\",Arial,sans-serif;'>

  <!-- Wrapper -->
  <table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#020617;'>
    <tr><td align='center' style='padding:40px 15px;'>

      <!-- Card -->
      <table width='620' cellpadding='0' cellspacing='0' border='0'
             style='background:#0a0e1a;border-radius:16px;border:1px solid rgba(255, 255, 255, 0.06);
                    box-shadow:0 4px 24px rgba(0,0,0,0.4);overflow:hidden;'>

        <!-- Top accent bar -->
        <tr>
          <td style='background:{$accentColor};height:6px;'></td>
        </tr>

        <!-- Logo row -->
        <tr>
          <td style='padding:28px 40px 0;'>
            <span style='font-size:22px;font-weight:800;color:{$accentColor};
                         letter-spacing:-0.5px;'>
              GrapeTask
            </span>
          </td>
        </tr>

        <!-- Heading -->
        <tr>
          <td style='padding:24px 40px 0;'>
            <h1 style='margin:0;font-size:24px;font-weight:700;color:#ffffff;line-height:1.3;'>
              {$heading}
            </h1>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style='padding:18px 40px 0;font-size:15px;color:#d4d4d8;line-height:1.75;'>
            {$bodyHtml}
          </td>
        </tr>

        <!-- CTA Button -->
        <tr><td style='padding:0 40px;'>{$btn}</td></tr>

        <!-- Divider -->
        <tr>
          <td style='padding:28px 40px 0;'>
            <hr style='border:none;border-top:1px solid rgba(255, 255, 255, 0.06);margin:0;'>
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style='padding:20px 40px 32px;font-size:12px;color:#71717a;line-height:1.6;'>
            You received this email because you have an account on
            <a href='https://grapetask.com' style='color:{$accentColor};text-decoration:none;'>GrapeTask</a>.
            If you have questions, reply to this email or visit our
            <a href='https://grapetask.com/support' style='color:{$accentColor};text-decoration:none;'>Help Center</a>.
            <br><br>
            &copy; " . date('Y') . " GrapeTask &mdash; All rights reserved.
          </td>
        </tr>

      </table>
    </td></tr>
  </table>

</body>
</html>";

            Mail::html($html, function ($msg) use ($toEmail, $toName, $subject) {
                $msg->to($toEmail, $toName)->subject($subject);
            });

            Log::info("✅ Email sent: [{$subject}] → {$toEmail}");

        } catch (\Exception $e) {
            Log::error("❌ Email failed: [{$subject}] → {$toEmail} | " . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // UTILITY HELPERS
    // ═══════════════════════════════════════════════════════════════
    protected function formatPhoneNumber($phoneNumber)
    {
        if (empty($phoneNumber)) return '';
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        if (strpos($phoneNumber, '92') === 0) return substr($phoneNumber, 2);
        if (strpos($phoneNumber, '0') === 0)  return substr($phoneNumber, 1);
        return $phoneNumber;
    }

    protected function generateUUID()
    {
        return Str::uuid()->toString();
    }

    protected function getCurrentDollarRate($dollarAmount)
    {
        if (!is_numeric($dollarAmount)) {
            Log::error('Invalid dollar amount', ['amount' => $dollarAmount]);
            return 0;
        }
        $dollarAmount = (float) $dollarAmount;
        try {
            $appId   = config('services.openexchangerates.app_id', '98db0d40f9f14eb381137575a0a17393');
            $response = Http::get("https://openexchangerates.org/api/latest.json", [
                'app_id' => $appId, 'base' => 'USD'
            ]);
            if (!$response->successful()) return round($dollarAmount * 280, 2);
            $data = $response->json();
            return isset($data['rates']['PKR'])
                ? round($dollarAmount * $data['rates']['PKR'], 2)
                : round($dollarAmount * 280, 2);
        } catch (Exception $e) {
            Log::error('Exchange rate error', ['error' => $e->getMessage()]);
            return round($dollarAmount * 280, 2);
        }
    }

    protected function parseDollarAmount($amountString)
    {
        if (is_numeric($amountString)) return (float) $amountString;
        $amount = preg_replace('/[^0-9.]/', '', $amountString);
        return is_numeric($amount) ? (float) $amount : 0;
    }

    protected function calculateRequiredBids($price)
    {
        if ($price <= 50)  return 5;
        if ($price <= 100) return 10;
        if ($price <= 150) return 15;
        if ($price <= 200) return 20;
        if ($price <= 250) return 25;
        if ($price <= 300) return 30;
        if ($price <= 350) return 35;
        if ($price <= 400) return 40;
        if ($price <= 450) return 45;
        if ($price <= 500) return 50;
        return 55;
    }

    // ═══════════════════════════════════════════════════════════════
    // 1. ORDER CREATE
    //    Emails: Seller (new order received)
    // ═══════════════════════════════════════════════════════════════
    public function orderCreate(Request $request)
    {
        Log::info('OrderController@orderCreate', ['input' => $request->all()]);

        try {
            $validated = $request->validate([
                'seller_id'  => 'required|exists:users,id',
                'gig_id'     => 'required|exists:gigs,id',
                'package_id' => 'required|exists:gigpackages,id',
                'status'     => 'required|string',
                'type'       => 'required|string',
            ]);

            $buyer = auth()->user();
            if (!$buyer) return response(['status' => false, 'message' => 'Unauthenticated'], 401);

            $package = Gigpackage::where(['id' => $validated['package_id'], 'gig_id' => $validated['gig_id']])->first();
            if (!$package) return response(['status' => false, 'message' => 'Package not found'], 404);

            $amountInUSD = $this->parseDollarAmount($package->total);
            $priceInPKR  = $this->getCurrentDollarRate($amountInUSD);
            if ($priceInPKR <= 0) return response(['status' => false, 'message' => 'Invalid price'], 400);

            return DB::transaction(function () use ($validated, $buyer, $package, $amountInUSD) {

                $order = Order::create([
                    'seller_id'  => $validated['seller_id'],
                    'client_id'  => $buyer->id,
                    'gig_id'     => $validated['gig_id'],
                    'package_id' => $validated['package_id'],
                    'price'      => $amountInUSD,
                    'status'     => $validated['status'],
                    'type'       => $validated['type'],
                ]);

                $gig    = Gig::with('media')->find($validated['gig_id']);
                if (!$gig) throw new \Exception('Gig not found');
                $seller = Users::find($validated['seller_id']);
                if (!$seller) throw new \Exception('Seller not found');

                // Escrow
                $escrow = (new EscrowService())->createTransaction([
                    'amount'              => $amountInUSD,
                    'description'         => 'Gig: ' . $gig->title,
                    'project_title'       => $gig->title,
                    'project_description' => $gig->description,
                    'buyer'  => ['first_name' => $buyer->fname,  'last_name' => $buyer->lname,  'email' => $buyer->email],
                    'seller' => ['first_name' => $seller->fname, 'last_name' => $seller->lname, 'email' => $seller->email],
                ]);
                if (!$escrow['success']) throw new \Exception($escrow['error']);

                $checkoutURL = $escrow['data']['payments'][0]['url'] ?? null;

                // ── DB Notification ──────────────────────────────────────
                Notification::send($seller, new NewOrderNotification($order, $buyer));

                // ── EMAIL to SELLER ──────────────────────────────────────
                if ($seller->email) {
                    $this->sendEmail(
                        $seller->email,
                        $seller->fname . ' ' . $seller->lname,
                        "🎉 New Order Received — Order #{$order->id} | GrapeTask",
                        "You've Got a New Order! 🎉",
                        "<p>Hello <strong>{$seller->fname}</strong>,</p>
                         <p>Great news! <strong>{$buyer->fname} {$buyer->lname}</strong> just placed a new order on your gig.</p>
                         <table width='100%' style='background:#F9F9FF;border-radius:8px;padding:16px;border-left:4px solid #6C47FF;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Gig:</strong></td><td>{$gig->title}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Amount:</strong></td><td>\${$amountInUSD}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Client:</strong></td><td>{$buyer->fname} {$buyer->lname}</td></tr>
                         </table>
                         <p>Log in to GrapeTask to review the order and get started. Deliver excellence! 🚀</p>",
                        'View My Orders',
                        url('/orders/' . $order->id),
                        '#6C47FF'
                    );
                }

                return response([
                    'status'   => true,
                    'message'  => 'Order created successfully',
                    'data'     => $order,
                    'checkout' => $checkoutURL,
                ], 200);
            });

        } catch (ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Order create failed', ['error' => $e->getMessage()]);
            return response(['status' => false, 'message' => 'Could not create order: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // LIST METHODS (no notifications — kept as-is)
    // ═══════════════════════════════════════════════════════════════
    public function orderList(Request $request)
    {
        try {
            $data = Order::with('seller', 'client', 'bd', 'gig', 'package')->get();
            return response(['status' => true, 'message' => 'All orders retrieved successfully', 'data' => $data], 200);
        } catch (Exception $e) {
            return response(['status' => false, 'message' => 'Failed to retrieve orders: ' . $e->getMessage()], 500);
        }
    }

    public function sellerOrderList(Request $request)
    {
        try {
            $validatedData = $request->validate(['seller_id' => 'required|exists:users,id']);
            $sellerId = $request->query('seller_id') ?? $validatedData['seller_id'];
            $data = Order::where('seller_id', $sellerId)
                ->with(['seller', 'client', 'bd', 'gig', 'package', 'offer:id,order_id,date'])->get();
            return response(['status' => true, 'message' => 'All seller orders retrieved successfully', 'data' => $data], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response(['status' => false, 'message' => 'Failed to retrieve seller orders: ' . $e->getMessage()], 500);
        }
    }

    public function bdOrderList(Request $request)
    {
        try {
            $validatedData = $request->validate(['bd_id' => 'required|exists:users,id']);
            $data = Order::where('bd_id', $validatedData['bd_id'])
                ->with(['seller', 'client', 'bd', 'gig', 'package', 'buyerrequest', 'offer:id,order_id,date'])->get();
            return response(['status' => true, 'message' => 'All bd orders retrieved successfully', 'data' => $data], 200);
        } catch (ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            return response(['status' => false, 'message' => 'Failed to retrieve bd orders: ' . $e->getMessage()], 500);
        }
    }

    public function clientOrderList(Request $request)
    {
        try {
            $validatedData = $request->validate(['client_id' => 'required|exists:users,id']);
            $clientId = $request->query('client_id') ?? $validatedData['client_id'];
            $data = Order::where('client_id', $clientId)
                ->with(['seller', 'client', 'bd', 'gig', 'package', 'offer:id,order_id,date'])->get();
            return response(['status' => true, 'message' => 'All client orders retrieved successfully', 'data' => $data], 200);
        } catch (ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            return response(['status' => false, 'message' => 'Failed to retrieve client orders: ' . $e->getMessage()], 500);
        }
    }

    public function gigOrderList(Request $request)
    {
        try {
            $validatedData = $request->validate(['gig_id' => 'required|exists:gigs,id']);
            $data = Order::where('gig_id', $validatedData['gig_id'])
                ->with('seller', 'client', 'bd', 'gig', 'package')->get();
            return response(['status' => true, 'message' => 'All gig orders retrieved successfully', 'data' => $data], 200);
        } catch (ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            return response(['status' => false, 'message' => 'Failed to retrieve gig orders: ' . $e->getMessage()], 500);
        }
    }



public function buyerRequest(Request $request)
    {
        Log::info('OrderController@buyerRequest triggered', ['request' => $request->all()]);

        try {
            $validatedData = $request->validate([
                'title'       => 'required|string|max:255',
                'description' => 'required|string',
                'category_id' => 'required|exists:categories,id',
                'price'       => 'required|string',
                'date'        => 'required|date',
                'visibility'  => 'required|string|in:public,inviteOnly',
                'invite_bds'  => 'nullable|array',
                'invite_bds.*'=> 'exists:users,id',
                'media'       => 'nullable|array', 
                'media.*'     => 'file|mimes:jpeg,png,jpg,pdf,doc,docx,mp4,avi,mkv|max:51200', 
            ]);

            $user = auth()->user();
            if (!$user) return response(['status' => false, 'message' => 'Authentication required'], 401);

            // ── DIRECT MAIN DIRECTORY UPLOAD (No public_path) ──
            $mediaLinks = [];
            if ($request->hasFile('media')) {
                foreach ($request->file('media') as $file) {
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    
                    // base_path() aapke project ki main root directory hoti hai
                    $destinationPath = base_path('uploads/buyerrequest-clint');
                    
                    // File ko main directory me move karein
                    $file->move($destinationPath, $filename);
                    
                    // URL link generate karein
                    $mediaLinks[] = url('uploads/buyerrequest-clint/' . $filename);
                }
            }

            // ── DATABASE ENTRY (Extra slashes fix) ──
            $buyer = BuyerRequest::create([
                'title'       => $validatedData['title'],
                'client_id'   => $user->id,
                'description' => $validatedData['description'],
                'category_id' => $validatedData['category_id'],
                'price'       => $validatedData['price'],
                'date'        => $validatedData['date'],
                'visibility'  => $validatedData['visibility'],
                'invite_bds'  => $validatedData['visibility'] === 'inviteOnly'
                                    ? $validatedData['invite_bds']
                                    : ['all'],
                                    
                // 🔴 YAHAN FIX KIYA HAI: json_encode hata diya hai taake extra slashes (\/) na aayein
                // Model me casts array laga hua hai wo khud isko theek se handle kar lega
                'media'       => !empty($mediaLinks) ? $mediaLinks : null, 
            ]);

            // ── Notifications + Emails ───────────────────────────────
            try {
                $usersToNotify = collect();
                if ($validatedData['visibility'] === 'inviteOnly' && !empty($validatedData['invite_bds'])) {
                    $usersToNotify = Users::whereIn('id', $validatedData['invite_bds'])->get();
                } else {
                    $usersToNotify = Users::whereIn('role', [
                        'bd',
                        'bidder/company representative/middleman',
                    ])->get();
                }

                $clientName = $user->fname ?? $user->name ?? 'Client';

                foreach ($usersToNotify as $recipient) {
                    Notification::send($recipient, new MyNotification([
                        'from_name'  => $clientName,
                        'email_type' => 'new_buyer_request',
                        'message'    => "📢 New Buyer Request! {$clientName} posted a new job.",
                        'action_url' => "/userBuyerRequest/" . $buyer->id,
                    ]));
                }

                // ── TELEGRAM ADMIN NOTIFICATION ──────────────────────────
                $telegramToken = '8224891808:AAEaJ6QjUDYVBDoDfvw2xUakw6d2Yi_-YlU'; 
                $telegramChatIds = '5920449511,8754383931'; 

                if (!empty($telegramToken) && $telegramToken !== 'YOUR_BOT_TOKEN_HERE' && !empty($telegramChatIds)) {
                    $chatIds = array_unique(explode(',', $telegramChatIds));
                    
                    $shortDescription = \Illuminate\Support\Str::limit($validatedData['description'] ?? 'No description', 150);

                    $telegramMessage = "🚀 <b>Naya Buyer Request Post Hua Hai!</b> 🚀\n";
                    $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
                    
                    $telegramMessage .= "👤 <b>Client:</b> <code>{$clientName}</code>\n";
                    $telegramMessage .= "📌 <b>Title:</b> <b>{$validatedData['title']}</b>\n";
                    $telegramMessage .= "💰 <b>Budget:</b> 💲<b>{$validatedData['price']}</b>\n";
                    $telegramMessage .= "⏳ <b>Deadline:</b> <code>{$validatedData['date']}</code>\n";
                    $telegramMessage .= "👁 <b>Visibility:</b> <code>" . ucfirst($validatedData['visibility']) . "</code>\n";
                    
                    if (count($mediaLinks) > 0) {
                        $telegramMessage .= "📎 <b>Attachments:</b> <code>" . count($mediaLinks) . " files uploaded</code>\n";
                    }

                    $telegramMessage .= "\n📝 <b>Job Description:</b>\n";
                    $telegramMessage .= "<i>\"{$shortDescription}\"</i>\n\n";
                    
                    $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                    $telegramMessage .= "👇 <b>Mukammal Details Aur Offer Submit Karne Ke Liye:</b>\n";
                    $telegramMessage .= "🔗 <a href='" . url('/userBuyerRequest/' . $buyer->id) . "'>🖥️ View Full Request Here</a>";

                    foreach ($chatIds as $chatId) {
                        $chatId = trim($chatId);
                        if (!empty($chatId)) {
                            \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                'chat_id' => $chatId,
                                'text' => $telegramMessage,
                                'parse_mode' => 'HTML',
                                'disable_web_page_preview' => true,
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::error('Buyer Request Notification/Email failed', ['error' => $e->getMessage()]);
            }

            return response(['status' => true, 'message' => 'Buyer Request created successfully', 'data' => $buyer], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response(['status' => false, 'message' => 'Failed to create buyer request: ' . $e->getMessage()], 500);
        }
    }

    public function buyerRequestList()
    {
        try {
            $data = BuyerRequest::with('client', 'category', 'offers')
                ->whereDoesntHave('offers', fn($q) => $q->where('status', 'accepted'))->get();
            return response(['status' => true, 'message' => 'All Buyer Requests retrieved successfully', 'data' => $data], 200);
        } catch (Exception $e) {
            return response(['status' => false, 'message' => 'Failed to retrieve buyer requests: ' . $e->getMessage()], 500);
        }
    }

    public function bdBuyerRequestList(Request $request)
    {
        try {
            $data = BuyerRequest::with(['client', 'category', 'offers'])
                // Fix: Check if creator is a client OR just remove this whereHas block entirely
                ->whereHas('client', fn($q) => $q->whereIn('role', ['client', 'buyer']))
                // Fix: Only show requests that don't have an accepted offer yet
                ->whereDoesntHave('offers', fn($q) => $q->where('status', 'accepted'))
                ->latest()
                ->get();
                
            return response(['status' => true, 'message' => 'BD Buyer Requests retrieved successfully', 'data' => $data], 200);
        } catch (Exception $e) {
            return response(['status' => false, 'message' => 'Failed to retrieve BD buyer requests: ' . $e->getMessage()], 500);
        }
    }

    public function buyerClientList(Request $request)
    {
        try {
            $validatedData = $request->validate(['client_id' => 'required|exists:users,id']);
            $clientId = $request->query('client_id') ?? $validatedData['client_id'];
            $data = BuyerRequest::with('client', 'category', 'offers')
                ->where('client_id', $clientId)
                ->whereDoesntHave('offers', fn($q) => $q->where('status', 'accepted'))->get();
            return response(['status' => true, 'message' => 'Filtered Requests retrieved successfully', 'data' => $data], 200);
        } catch (ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            return response(['status' => false, 'message' => 'Failed to retrieve client buyer requests: ' . $e->getMessage()], 500);
        }
    }

// ═══════════════════════════════════════════════════════════════
    // 3. OFFER REQUEST (BD submits offer)
    //    Emails: Client (new offer received) + Expert (job invitation)
    // ═══════════════════════════════════════════════════════════════
    public function offerRequest(Request $request)
    {
        Log::info('OrderController@offerRequest triggered', ['request' => $request->all()]);

        try {
            $validated = $request->validate([
                'id'          => 'nullable|exists:buyer_requests,id',
                'client_id'   => 'required|exists:users,id',
                'gig_id'      => 'nullable|exists:gigs,id',
                'description' => 'required|string',
                'price'       => 'required|string',
                'date'        => 'required|date',
                'expert_id'   => 'nullable|exists:users,id',
            ]);

            $bd = auth()->user();
            if (!$bd) return response(['status' => false, 'message' => 'Authentication required'], 401);

            $price        = $this->parseDollarAmount($validated['price']);
            $requiredBids = $this->calculateRequiredBids($price);

            if ($bd->total_bids < $requiredBids) {
                return response([
                    'status'  => false,
                    'message' => "Not enough bids. You need {$requiredBids}, available {$bd->total_bids}.",
                ], 400);
            }

            if (empty($validated['id'])) {
                $buyerRequest = BuyerRequest::create([
                    'client_id'   => $validated['client_id'],
                    'title'       => 'Private Offer from Chat',
                    'description' => $validated['description'],
                    'price'       => $price,
                    'date'        => $validated['date'],
                    'status'      => 'active',
                    'is_private'  => true,
                ]);
                $validated['id'] = $buyerRequest->id;
            }

            return DB::transaction(function () use ($bd, $validated, $price, $requiredBids) {

                $bd->decrement('total_bids', $requiredBids);
                Bid::create(['user_id' => $bd->id, 'type' => 'spend', 'amount' => $requiredBids, 'reason' => 'offer_submission']);

                $offer = Offer::create([
                    'buyer_request_id' => $validated['id'],
                    'user_id'          => $bd->id,
                    'buyer_id'         => $validated['client_id'],
                    'gig_id'           => $validated['gig_id'] ?? null,
                    'description'      => $validated['description'],
                    'price'            => $price,
                    'date'             => $validated['date'],
                    'expert_id'        => $validated['expert_id'] ?? null,
                    'status'           => 'pending',
                ]);

                // ── 1. CLIENT notification + EMAIL ──────────────────────
                $clientNameForTg = 'Unknown';
                try {
                    $client = Users::find($validated['client_id']);
                    if ($client) {
                        $clientNameForTg = $client->fname . ' ' . ($client->lname ?? '');
                        Notification::send($client, new MyNotification([
                            'from_name'  => $bd->fname ?? 'BD',
                            'email_type' => 'new_offer',
                            'message'    => "🎉 New Offer! BD sent you a \${$price} offer.",
                            'action_url' => "/offers/" . $offer->id,
                        ]));

                        if ($client->email) {
                            $this->sendEmail(
                                $client->email,
                                $client->fname . ' ' . $client->lname,
                                "💼 New Offer Received — \${$price} | GrapeTask",
                                "You Have a New Offer! 💼",
                                "<p>Hello <strong>{$client->fname}</strong>,</p>
                                 <p>A Business Developer, <strong>{$bd->fname} {$bd->lname}</strong>, has submitted an offer in response to your request on GrapeTask.</p>
                                 <table width='100%' style='background:#F9FFF9;border-radius:8px;padding:16px;border-left:4px solid #00C851;margin:16px 0;'>
                                   <tr><td style='padding:4px 0;'><strong>Offer Amount:</strong></td><td><strong style='color:#00C851;font-size:18px;'>\${$price}</strong></td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Delivery Date:</strong></td><td>{$validated['date']}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Submitted By:</strong></td><td>{$bd->fname} {$bd->lname}</td></tr>
                                 </table>
                                 <p><strong>Description:</strong><br>{$validated['description']}</p>
                                 <p>Review the offer and accept it to get started right away!</p>",
                                'Review & Accept Offer',
                                url('/offers/' . $offer->id),
                                '#00C851'
                            );
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Client offer email failed', ['error' => $e->getMessage()]);
                }

                // ── 2. EXPERT notification + EMAIL (if invited) ─────────
                $expertNameForTg = 'None';
                if (!empty($validated['expert_id'])) {
                    $expert = Users::find($validated['expert_id']);
                    $br     = BuyerRequest::find($validated['id']);

                    if ($expert && $br) {
                        $expertNameForTg = $expert->fname . ' ' . ($expert->lname ?? '');
                        $invitation = JobInvitation::create([
                            'buyer_request_id' => $br->id,
                            'client_id'        => $validated['client_id'],
                            'expert_id'        => $validated['expert_id'],
                            'bd_id'            => $bd->id,
                            'offer_id'         => $offer->id,
                            'status'           => 'pending',
                        ]);

                        try {
                            Notification::send($expert, new ExpertJobInvitationNotification($bd, $br, $invitation));

                            if ($expert->email) {
                                $this->sendEmail(
                                    $expert->email,
                                    $expert->fname . ' ' . $expert->lname,
                                    "🎯 Job Invitation — You've Been Invited! | GrapeTask",
                                    "You've Been Invited to a Project! 🎯",
                                    "<p>Hello <strong>{$expert->fname}</strong>,</p>
                                     <p><strong>{$bd->fname} {$bd->lname}</strong> (Business Developer) personally invites you to work on an exciting project!</p>
                                     <table width='100%' style='background:#FFFDF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                                       <tr><td style='padding:4px 0;'><strong>Project Title:</strong></td><td>{$br->title}</td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Budget:</strong></td><td>\${$price}</td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Deadline:</strong></td><td>{$validated['date']}</td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Invited By:</strong></td><td>{$bd->fname} {$bd->lname}</td></tr>
                                     </table>
                                     <p><strong>Project Description:</strong><br>{$br->description}</p>
                                     <p>This is a personal invitation — accept it before someone else does! ⚡</p>",
                                    'Accept Job Invitation',
                                    url('/invitations/' . $invitation->id),
                                    '#FF9800'
                                );
                            }
                        } catch (\Exception $e) {
                            Log::error('Expert invitation email failed', ['error' => $e->getMessage()]);
                        }
                    }
                }

                // ── TELEGRAM ADMIN NOTIFICATION (Offer Submitted with Full Details) ─────────
                try {
                    $telegramToken = '8657065866:AAGeHqDD9OLvdeRJTXBJlSScYMcRHn_vzPk';
                    $telegramChatIds = '5920449511,8754383931';
                    if (!empty($telegramToken) && !empty($telegramChatIds)) {
                        $chatIds = array_unique(explode(',', $telegramChatIds));
                        
                        // Description zyada lambi na ho isliye thora limit kar diya taake message phate nahi
                        $shortDescription = \Illuminate\Support\Str::limit($validated['description'], 300);

                        $telegramMessage = "📝 <b>New Offer Submitted! (Full Details)</b>\n";
                        $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                        $telegramMessage .= "💼 <b>BD Name:</b> <code>{$bd->fname} " . ($bd->lname ?? '') . "</code>\n";
                        $telegramMessage .= "👤 <b>Client Name:</b> <code>{$clientNameForTg}</code>\n";
                        $telegramMessage .= "👨‍💻 <b>Expert Invited:</b> <code>{$expertNameForTg}</code>\n";
                        $telegramMessage .= "💰 <b>Amount:</b> 💲<b>{$price}</b>\n";
                        $telegramMessage .= "⏳ <b>Delivery Date:</b> <code>{$validated['date']}</code>\n\n";
                        
                        $telegramMessage .= "📑 <b>Offer Description:</b>\n";
                        $telegramMessage .= "<i>\"{$shortDescription}\"</i>\n\n";
                        $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                        $telegramMessage .= "🔗 <a href='" . url('/offers/' . $offer->id) . "'>🖥️ View Full Offer</a>";
                        
                        foreach ($chatIds as $chatId) {
                            $chatId = trim($chatId);
                            if (!empty($chatId)) {
                                \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                    'chat_id' => $chatId, 
                                    'text' => $telegramMessage, 
                                    'parse_mode' => 'HTML', 
                                    'disable_web_page_preview' => true,
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) { Log::error('TG fail', ['error' => $e->getMessage()]); }
                // ─────────────────────────────────────────────────────────

                return response(['status' => true, 'message' => 'Offer request created successfully', 'data' => $offer], 200);
            });
        } catch (\Exception $e) {
            Log::error('Offer Request Failed', ['error' => $e->getMessage()]);
            return response(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
    // ═══════════════════════════════════════════════════════════════
    // 4. ACCEPT OFFER (Client accepts, submits payment)
    //    Emails: Client (payment submitted), BD (action required), Expert (great news)
    // ═══════════════════════════════════════════════════════════════
    public function acceptOffer(Request $request)
    {
        Log::info('OrderController@acceptOffer triggered', ['request' => $request->all()]);

        try {
            $validated = $request->validate([
                'offerId'          => 'nullable|exists:offers,id',
                'gig_id'           => 'required_without:offerId|exists:gigs,id',
                'package_id'       => 'required_with:gig_id|exists:gigpackages,id',
                'type'             => 'nullable|string',
                'payment_method'   => 'required|string|in:jazzcash,bank_transfer',
                'transfer_receipt' => 'required_if:payment_method,bank_transfer|file|mimes:jpg,jpeg,png,pdf|max:10240',
            ]);

            $client = auth()->user();
            if (!$client) return response(['status' => false, 'message' => 'Authentication required'], 401);

            return DB::transaction(function () use ($validated, $client, $request) {

                // Offer
                $offer = null;
                if (!empty($validated['offerId'])) {
                    $offer = Offer::where('id', $validated['offerId'])->lockForUpdate()->firstOrFail();
                    if ($offer->status === 'accepted') throw new Exception('Offer already accepted');
                    $offer->update(['status' => 'accepted']);
                } else {
                    $gigModel = Gig::find($validated['gig_id']);
                    $offer = Offer::create([
                        'gig_id'      => $validated['gig_id'],
                        'expert_id'   => $gigModel->user_id,
                        'user_id'     => $gigModel->user_id,
                        'buyer_id'    => $client->id,
                        'package_id'  => $validated['package_id'],
                        'price'       => Gigpackage::find($validated['package_id'])->total,
                        'description' => 'Auto-created offer',
                        'status'      => 'accepted',
                    ]);
                }

                // Receipt upload
                $receiptFullUrl = null;
                if ($request->payment_method === 'bank_transfer' && $request->hasFile('transfer_receipt')) {
                    $file     = $request->file('transfer_receipt');
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $file->move('uploads/receipts', $filename);
                    $receiptFullUrl = asset('uploads/receipts/' . $filename);
                }

                $order = Order::updateOrCreate(
                    ['offer_id' => $offer->id],
                    [
                        'buyer_request_id'      => $offer->buyer_request_id,
                        'seller_id'             => $offer->expert_id,
                        'client_id'             => $client->id,
                        'gig_id'                => $offer->gig_id,
                        'bd_id'                 => $offer->user_id,
                        'package_id'            => $offer->package_id,
                        'price'                 => (float) str_replace('$', '', $offer->price),
                        'status'                => $request->payment_method === 'bank_transfer' ? 'pending Acceptance' : 'active',
                        'type'                  => $validated['type'] ?? 'custom',
                        'payment_method'        => $validated['payment_method'],
                        'transfer_receipt_path' => $receiptFullUrl,
                    ]
                );

                $offer->update(['order_id' => $order->id]);

                // ── 1. CLIENT email ──────────────────────────────────────
                if ($client->email) {
                    $this->sendEmail(
                        $client->email,
                        $client->fname . ' ' . $client->lname,
                        "✅ Payment Submitted — Verification Pending | GrapeTask",
                        "Payment Submitted Successfully ✅",
                        "<p>Dear <strong>{$client->fname}</strong>,</p>
                         <p>Thank you for submitting your payment for <strong>Order #{$order->id}</strong>. We have received it successfully!</p>
                         <table width='100%' style='background:#F0FFF4;border-radius:8px;padding:16px;border-left:4px solid #4CAF50;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Amount:</strong></td><td>\${$order->price}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Payment Method:</strong></td><td>" . ucfirst($order->payment_method) . "</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#FF9800;font-weight:700;'>Pending Verification</span></td></tr>
                         </table>
                         <p>Our admin team is reviewing your payment. Once approved, your project will officially begin. We appreciate your patience! 🙏</p>",
                        'Track My Order',
                        url('/orders/' . $order->id),
                        '#4CAF50'
                    );
                }

                // ── 2. BD notification + email ───────────────────────────
                if ($order->bd_id) {
                    $bd = Users::find($order->bd_id);
                    if ($bd) {
                        $bd->notify(new MyNotification([
                            'from_name'  => $client->fname,
                            'email_type' => 'offer_accepted',
                            'message'    => "✅ Offer Accepted! Client {$client->fname} accepted offer (Order #{$order->id}).",
                            'action_url' => "/orders/" . $order->id,
                        ]));

                        if ($bd->email) {
                            $this->sendEmail(
                                $bd->email,
                                $bd->fname . ' ' . $bd->lname,
                                "🔔 Action Required: Payment Submitted — Order #{$order->id} | GrapeTask",
                                "Client Payment Is Pending Verification 🔔",
                                "<p>Hello <strong>{$bd->fname}</strong>,</p>
                                 <p>Your client <strong>{$client->fname} {$client->lname}</strong> has submitted payment for an order you facilitated.</p>
                                 <table width='100%' style='background:#FFFBF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                                   <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Amount:</strong></td><td>\${$order->price}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Client:</strong></td><td>{$client->fname} {$client->lname}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#FF9800;font-weight:700;'>Awaiting Admin Approval</span></td></tr>
                                 </table>
                                 <p>The GrapeTask Admin will verify the payment shortly. Once approved, the project will officially begin. Keep an eye out! 👀</p>",
                                'View Order Details',
                                url('/orders/' . $order->id),
                                '#FF9800'
                            );
                        }
                    }
                }

                // ── 3. EXPERT (Seller) notification + email ──────────────
                if ($order->seller_id) {
                    $expert = Users::find($order->seller_id);
                    if ($expert) {
                        $expert->notify(new MyNotification([
                            'from_name'  => $client->fname,
                            'email_type' => 'offer_accepted',
                            'message'    => "✅ Great News! Client {$client->fname} accepted Order #{$order->id}.",
                            'action_url' => "/orders/" . $order->id,
                        ]));

                        if ($expert->email) {
                            $this->sendEmail(
                                $expert->email,
                                $expert->fname . ' ' . $expert->lname,
                                "🎉 Great News! Offer Accepted — Order #{$order->id} | GrapeTask",
                                "Your Offer Was Accepted! 🎉",
                                "<p>Hello <strong>{$expert->fname}</strong>,</p>
                                 <p>Congratulations! <strong>{$client->fname} {$client->lname}</strong> has accepted your offer and submitted payment for <strong>Order #{$order->id}</strong>.</p>
                                 <table width='100%' style='background:#F0F4FF;border-radius:8px;padding:16px;border-left:4px solid #2196F3;margin:16px 0;'>
                                   <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Amount:</strong></td><td>\${$order->price}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Client:</strong></td><td>{$client->fname} {$client->lname}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#FF9800;font-weight:700;'>Payment Under Verification</span></td></tr>
                                 </table>
                                 <p>The payment is being verified by our Admin team. Once approved, the project will officially start. Prepare to deliver your best work! 🚀</p>",
                                'View Order Details',
                                url('/orders/' . $order->id),
                                '#2196F3'
                            );
                        }
                    }
                }

                // ── TELEGRAM ADMIN NOTIFICATION (Offer Accepted & Paid) ──
                try {
                    $telegramToken = '8657065866:AAGeHqDD9OLvdeRJTXBJlSScYMcRHn_vzPk';
                    $telegramChatIds = '5920449511,8754383931';
                    if (!empty($telegramToken) && !empty($telegramChatIds)) {
                        $chatIds = array_unique(explode(',', $telegramChatIds));
                        $telegramMessage = "💳 <b>Payment Submitted & Offer Accepted!</b>\n";
                        $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                        $telegramMessage .= "👤 <b>Client:</b> {$client->fname} " . ($client->lname ?? '') . "\n";
                        $telegramMessage .= "🛒 <b>Order ID:</b> #{$order->id}\n";
                        $telegramMessage .= "💰 <b>Amount:</b> \${$order->price}\n";
                        $telegramMessage .= "🏦 <b>Payment Method:</b> " . ucfirst($order->payment_method) . "\n";
                        $telegramMessage .= "⚠️ <b>Status:</b> Pending Admin Verification\n";
                        $telegramMessage .= "🔗 <a href='" . url('/orders/' . $order->id) . "'>View Order</a>";
                        foreach ($chatIds as $chatId) {
                            $chatId = trim($chatId);
                            if (!empty($chatId)) {
                                \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                    'chat_id' => $chatId, 'text' => $telegramMessage, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) { Log::error('TG fail', ['error' => $e->getMessage()]); }
                // ─────────────────────────────────────────────────────────

                return response([
                    'status'  => true,
                    'message' => 'Order successfully created and payment details saved.',
                    'data'    => $order,
                ], 200);
            });

        } catch (ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation Error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Error in acceptOffer', ['message' => $e->getMessage()]);
            return response(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 5. ACCEPT JOB INVITATION (Expert accepts)
    //    Emails: BD (expert accepted the invitation)
    // ═══════════════════════════════════════════════════════════════
    public function acceptJobInvitation(Request $request, $invitationId)
    {
        Log::info('acceptJobInvitation called', ['invitation_id' => $invitationId]);

        $expert = auth()->user();
        if (!$expert) return response()->json(['status' => false, 'message' => 'Authentication required'], 401);

        try {
            return DB::transaction(function () use ($invitationId, $expert) {

                $invitation = JobInvitation::with(['offer', 'order'])->find($invitationId);
                if (!$invitation) throw new Exception('Job invitation not found.');
                if (in_array($invitation->status, ['accepted', 'Accepted'])) throw new Exception('Already accepted.');
                if ($invitation->status === 'rejected') throw new Exception('Already rejected.');

                $invitation->update(['status' => 'accepted', 'accepted_at' => now()]);

                // Find offer
                $offer = null;
                if (!empty($invitation->offer_id)) $offer = Offer::find($invitation->offer_id);
                if (!$offer && !empty($invitation->order_id)) {
                    $order = Order::find($invitation->order_id);
                    if ($order && !empty($order->offer_id)) $offer = Offer::find($order->offer_id);
                }
                if (!$offer && !empty($invitation->buyer_request_id)) {
                    $offer = Offer::where('buyer_request_id', $invitation->buyer_request_id)
                        ->where('status', 'pending')->latest()->first();
                }

                if ($offer) {
                    $offer->update(['status' => 'expert_assigned', 'expert_id' => $expert->id, 'accepted_at' => now()]);
                    if (empty($invitation->offer_id)) $invitation->update(['offer_id' => $offer->id]);
                }

                // Find or create order
                $order = null;
                if (!empty($invitation->order_id)) $order = Order::find($invitation->order_id);
                elseif ($offer && !empty($offer->order_id)) $order = Order::find($offer->order_id);

                if ($order) {
                    $allowed = ['pending', 'created', 'expert_pending', 'pending Acceptance', 'Project Started'];
                    if (in_array($order->status, $allowed) || is_null($order->seller_id)) {
                        $order->update([
                            'seller_id'  => $expert->id,
                            'status'     => ($order->status === 'Project Started') ? 'Project Started' : 'expert_assigned',
                            'updated_at' => now(),
                        ]);
                    }
                } elseif ($offer) {
                    $order = Order::create([
                        'offer_id'         => $offer->id,
                        'buyer_request_id' => $offer->buyer_request_id ?? null,
                        'seller_id'        => $expert->id,
                        'client_id'        => $offer->buyer_id ?? $invitation->client_id ?? null,
                        'gig_id'           => $offer->gig_id ?? null,
                        'bd_id'            => $offer->user_id ?? $invitation->bd_id ?? null,
                        'price'            => is_numeric($offer->price) ? (float)$offer->price : (float)preg_replace('/[^0-9.]/', '', $offer->price),
                        'status'           => 'expert_assigned',
                        'type'             => 'offer-based',
                    ]);
                    $offer->update(['order_id' => $order->id]);
                }

                // ── BD notification + EMAIL ──────────────────────────────
                try {
                    if ($order && $order->bd_id) {
                        $bd = Users::find($order->bd_id);
                        if ($bd) {
                            Notification::send($bd, new ExpertInvitationResponseNotification($order, $expert));

                            if ($bd->email) {
                                $this->sendEmail(
                                    $bd->email,
                                    $bd->fname . ' ' . $bd->lname,
                                    "✅ Expert Accepted Invitation — Order #{$order->id} | GrapeTask",
                                    "Expert Has Accepted Your Invitation! ✅",
                                    "<p>Hello <strong>{$bd->fname}</strong>,</p>
                                     <p>Great news! The expert you invited, <strong>{$expert->fname} {$expert->lname}</strong>, has accepted the job invitation and is now officially assigned to the order.</p>
                                     <table width='100%' style='background:#F0FFF4;border-radius:8px;padding:16px;border-left:4px solid #4CAF50;margin:16px 0;'>
                                       <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Expert Name:</strong></td><td>{$expert->fname} {$expert->lname}</td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Expert Email:</strong></td><td>{$expert->email}</td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#4CAF50;font-weight:700;'>Expert Assigned ✅</span></td></tr>
                                     </table>
                                     <p>The expert is ready to begin work. Monitor progress from your dashboard!</p>",
                                    'View Order Dashboard',
                                    url('/orders/' . $order->id),
                                    '#4CAF50'
                                );
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Job acceptance email failed', ['error' => $e->getMessage()]);
                }

                // ── TELEGRAM ADMIN NOTIFICATION (Job Invitation Accepted) ──
                try {
                    $telegramToken = '8657065866:AAGeHqDD9OLvdeRJTXBJlSScYMcRHn_vzPk';
                    $telegramChatIds = '5920449511,8754383931';
                    if (!empty($telegramToken) && !empty($telegramChatIds)) {
                        $chatIds = array_unique(explode(',', $telegramChatIds));
                        $orderIdDisplay = $order ? $order->id : 'N/A';
                        $telegramMessage = "✅ <b>Job Invitation Accepted!</b>\n";
                        $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                        $telegramMessage .= "👨‍💻 <b>Expert:</b> {$expert->fname} " . ($expert->lname ?? '') . "\n";
                        $telegramMessage .= "📋 <b>Invitation ID:</b> #{$invitation->id}\n";
                        $telegramMessage .= "🛒 <b>Order ID:</b> #{$orderIdDisplay}\n";
                        $telegramMessage .= "🚀 <b>Status:</b> Expert Assigned\n";
                        if ($order) {
                            $telegramMessage .= "🔗 <a href='" . url('/orders/' . $order->id) . "'>View Order</a>";
                        }
                        foreach ($chatIds as $chatId) {
                            $chatId = trim($chatId);
                            if (!empty($chatId)) {
                                \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                    'chat_id' => $chatId, 'text' => $telegramMessage, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) { Log::error('TG fail', ['error' => $e->getMessage()]); }
                // ─────────────────────────────────────────────────────────

                return response()->json([
                    'status'  => true,
                    'message' => 'Job invitation accepted. Expert assigned.',
                    'data'    => ['invitation' => $invitation->fresh(), 'offer' => $offer?->fresh(), 'order' => $order?->fresh()],
                ], 200);
            });
        } catch (Exception $e) {
            Log::error('acceptJobInvitation failed', ['error' => $e->getMessage()]);
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

// ═══════════════════════════════════════════════════════════════
    // 6. REJECT JOB INVITATION (Expert rejects)
    //    Emails: BD (expert declined)
    // ═══════════════════════════════════════════════════════════════
    public function rejectJobInvitation(Request $request)
    {
        try {
            // 1. Validation mein 'reason' add kar diya
            $validatedData = $request->validate([
                'invitation_id' => 'required|exists:job_invitations,id',
                'reason'        => 'nullable|string|max:1000'
            ]);
            
            $expert = auth()->user();
            if (!$expert) return response(['status' => false, 'message' => 'Authentication required'], 401);

            $invitation = JobInvitation::find($validatedData['invitation_id']);
            if (!$invitation) return response(['status' => false, 'message' => 'Invitation not found'], 404);
            if ($invitation->expert_id != $expert->id) return response(['status' => false, 'message' => 'Not your invitation'], 403);

            return DB::transaction(function () use ($invitation, $expert, $validatedData) {

                // 2. Database mein 'reason' save karwa diya
                $invitation->update([
                    'status' => 'rejected',
                    'reason' => $validatedData['reason'] ?? null
                ]);

                $rejectReason = $validatedData['reason'] ?? 'No reason provided';

                // ── Notify BD/Client + EMAIL ─────────────────────────────
                try {
                    $notifyUserId = $invitation->bd_id ?? $invitation->client_id;
                    if ($notifyUserId) {
                        $userToNotify = Users::find($notifyUserId);
                        if ($userToNotify) {
                            $expertName = $expert->fname ?? 'Expert';
                            Notification::send($userToNotify, new MyNotification([
                                'from_name'  => $expertName,
                                'email_type' => 'invitation_rejected',
                                'message'    => "❌ {$expertName} rejected your Job Invitation.",
                                'action_url' => "/invitations/" . $invitation->id,
                            ]));

                            if ($userToNotify->email) {
                                $this->sendEmail(
                                    $userToNotify->email,
                                    $userToNotify->fname . ' ' . $userToNotify->lname,
                                    "❌ Expert Declined Invitation | GrapeTask",
                                    "Expert Has Declined the Invitation ❌",
                                    "<p>Hello <strong>{$userToNotify->fname}</strong>,</p>
                                     <p>Unfortunately, the expert you invited — <strong>{$expert->fname} {$expert->lname}</strong> — has declined the job invitation.</p>
                                     <table width='100%' style='background:#FFF5F5;border-radius:8px;padding:16px;border-left:4px solid #F44336;margin:16px 0;'>
                                       <tr><td style='padding:4px 0;'><strong>Invitation ID:</strong></td><td>#{$invitation->id}</td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Expert:</strong></td><td>{$expert->fname} {$expert->lname}</td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#F44336;font-weight:700;'>Declined ❌</span></td></tr>
                                       <tr><td style='padding:4px 0;'><strong>Reason:</strong></td><td><i>{$rejectReason}</i></td></tr>
                                     </table>
                                     <p>Don't worry! You can invite another expert or browse the GrapeTask marketplace to find the perfect match. 🔍</p>",
                                    'Find Another Expert',
                                    url('/experts'),
                                    '#F44336'
                                );
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Invitation rejection email failed', ['error' => $e->getMessage()]);
                }

                // ── TELEGRAM ADMIN NOTIFICATION (Job Invitation Rejected) ──
                try {
                    $telegramToken = '8657065866:AAGeHqDD9OLvdeRJTXBJlSScYMcRHn_vzPk';
                    $telegramChatIds = '5920449511,8754383931';
                    if (!empty($telegramToken) && !empty($telegramChatIds)) {
                        $chatIds = array_unique(explode(',', $telegramChatIds));
                        
                        // 3. Telegram message mein reason add kar diya
                        $telegramMessage = "❌ <b>Job Invitation Rejected!</b>\n";
                        $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                        $telegramMessage .= "👨‍💻 <b>Expert:</b> {$expert->fname} " . ($expert->lname ?? '') . "\n";
                        $telegramMessage .= "📋 <b>Invitation ID:</b> #{$invitation->id}\n";
                        $telegramMessage .= "⚠️ <b>Status:</b> Declined\n";
                        $telegramMessage .= "💬 <b>Reason:</b> <i>{$rejectReason}</i>\n";
                        
                        foreach ($chatIds as $chatId) {
                            $chatId = trim($chatId);
                            if (!empty($chatId)) {
                                \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                    'chat_id' => $chatId, 
                                    'text' => $telegramMessage, 
                                    'parse_mode' => 'HTML', 
                                    'disable_web_page_preview' => true,
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) { Log::error('TG fail', ['error' => $e->getMessage()]); }
                // ─────────────────────────────────────────────────────────

                return response()->json(['status' => true, 'message' => 'Invitation rejected', 'data' => $invitation], 200);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }
    // ═══════════════════════════════════════════════════════════════
    // 7. REJECT OFFER (Expert/Client rejects an offer)
    //    Emails: BD (offer rejected)
    // ═══════════════════════════════════════════════════════════════
    public function rejectOffer(Request $request)
    {
        try {
            $validatedData = $request->validate(['offerId' => 'required|exists:offers,id']);
            $expert = auth()->user();
            if (!$expert) return response(['status' => false, 'message' => 'Authentication required'], 401);

            $offer = Offer::find($validatedData['offerId']);
            if (!$offer) return response(['status' => false, 'message' => 'Offer not found'], 404);

            return DB::transaction(function () use ($validatedData, $expert, $offer) {

                $offer->update(['status' => 'rejected']);

                try {
                    $bdUser = Users::find($offer->user_id);
                    if ($bdUser) {
                        $expertName = $expert->fname ?? 'Expert';
                        Notification::send($bdUser, new MyNotification([
                            'from_name'  => $expertName,
                            'email_type' => 'offer_rejected',
                            'message'    => "❌ {$expertName} rejected Offer ID: {$offer->id}.",
                            'action_url' => "/offers/" . $offer->id,
                        ]));

                        if ($bdUser->email) {
                            $this->sendEmail(
                                $bdUser->email,
                                $bdUser->fname . ' ' . $bdUser->lname,
                                "❌ Offer Rejected — Offer #{$offer->id} | GrapeTask",
                                "Your Offer Was Rejected ❌",
                                "<p>Hello <strong>{$bdUser->fname}</strong>,</p>
                                 <p>Your submitted offer (ID: <strong>#{$offer->id}</strong>) has been rejected by <strong>{$expert->fname} {$expert->lname}</strong>.</p>
                                 <table width='100%' style='background:#FFF5F5;border-radius:8px;padding:16px;border-left:4px solid #F44336;margin:16px 0;'>
                                   <tr><td style='padding:4px 0;'><strong>Offer ID:</strong></td><td>#{$offer->id}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Offer Amount:</strong></td><td>\${$offer->price}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Rejected By:</strong></td><td>{$expert->fname} {$expert->lname}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#F44336;font-weight:700;'>Rejected ❌</span></td></tr>
                                 </table>
                                 <p>You can revise your offer or explore other opportunities on GrapeTask. Keep going! 💪</p>",
                                'Browse Requests',
                                url('/requests'),
                                '#F44336'
                            );
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Offer rejection email failed', ['error' => $e->getMessage()]);
                }

                // ── TELEGRAM ADMIN NOTIFICATION (Offer Rejected) ─────────
                try {
                    $telegramToken = '8657065866:AAGeHqDD9OLvdeRJTXBJlSScYMcRHn_vzPk';
                    $telegramChatIds = '5920449511,8754383931';
                    if (!empty($telegramToken) && !empty($telegramChatIds)) {
                        $chatIds = array_unique(explode(',', $telegramChatIds));
                        $telegramMessage = "❌ <b>Offer Rejected!</b>\n";
                        $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                        $telegramMessage .= "👤 <b>Rejected By:</b> {$expert->fname} " . ($expert->lname ?? '') . "\n";
                        $telegramMessage .= "📄 <b>Offer ID:</b> #{$offer->id}\n";
                        $telegramMessage .= "💰 <b>Amount:</b> \${$offer->price}\n";
                        $telegramMessage .= "⚠️ <b>Status:</b> Rejected\n";
                        foreach ($chatIds as $chatId) {
                            $chatId = trim($chatId);
                            if (!empty($chatId)) {
                                \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                    'chat_id' => $chatId, 'text' => $telegramMessage, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) { Log::error('TG fail', ['error' => $e->getMessage()]); }
                // ─────────────────────────────────────────────────────────

                return response(['status' => true, 'message' => 'Offer rejected successfully.'], 200);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

// ═══════════════════════════════════════════════════════════════
    // 8. JOB INVITATION (BD sends invite from order/offer)
    //    Emails: Expert (invited to job)
    // ═══════════════════════════════════════════════════════════════
    public function JobInvitation(Request $request)
    {
        Log::info('OrderController@JobInvitation triggered', ['request' => $request->all()]);

        try {
            $validatedData = $request->validate([
                'seller_id' => 'required|exists:users,id',
                'bdOrderId' => 'nullable|exists:orders,id',
                'offerId'   => 'nullable|exists:offers,id',
            ]);

            if (empty($validatedData['bdOrderId']) && empty($validatedData['offerId'])) {
                return response()->json(['status' => false, 'message' => 'Either bdOrderId or offerId must be provided.'], 422);
            }

            $buyerRequestId = null; $clientId = null; $bdId = null;
            $orderId = null; $offerId = null;

            if (!empty($validatedData['bdOrderId'])) {
                $order  = Order::find($validatedData['bdOrderId']);
                $offer  = Offer::find($order->offer_id);
                $buyerRequestId = $order->buyer_request_id ?? ($offer->buyer_request_id ?? null);
                $clientId = $order->client_id; $bdId = $order->bd_id;
                $orderId  = $order->id; $offerId = $order->offer_id ?? ($offer->id ?? null);
            } else {
                $offer = Offer::find($validatedData['offerId']);
                if (!$offer) return response()->json(['status' => false, 'message' => 'Offer not found.'], 404);
                $offerId = $offer->id;
                if (!empty($offer->order_id)) {
                    $order = Order::find($offer->order_id);
                    if ($order) {
                        $buyerRequestId = $order->buyer_request_id ?? ($offer->buyer_request_id ?? null);
                        $clientId = $order->client_id; $bdId = $order->bd_id; $orderId = $order->id;
                    } else {
                        $buyerRequestId = $offer->buyer_request_id ?? null;
                        $clientId = $offer->buyer_id ?? $offer->client_id ?? null;
                        $bdId = $offer->user_id;
                    }
                } else {
                    $buyerRequestId = $offer->buyer_request_id ?? null;
                    $clientId = $offer->buyer_id ?? $offer->client_id ?? null;
                    $bdId = $offer->user_id;
                }
            }

            $invitation = JobInvitation::create([
                'buyer_request_id' => $buyerRequestId,
                'client_id'        => $clientId,
                'expert_id'        => $validatedData['seller_id'],
                'bd_id'            => $bdId,
                'order_id'         => $orderId,
                'offer_id'         => $offerId,
                'status'           => 'pending',
            ]);

            // ── Expert notification + EMAIL ──────────────────────────
            try {
                $expertUser = Users::find($validatedData['seller_id']);
                if ($expertUser) {
                    $sender     = auth()->user();
                    $senderName = $sender ? ($sender->fname ?? 'Business Developer') : 'Business Developer';

                    Notification::send($expertUser, new MyNotification([
                        'from_name'  => $senderName,
                        'email_type' => 'new_job_invitation',
                        'message'    => "🎉 Job Invitation! {$senderName} invited you to a project.",
                        'action_url' => "/jobInvitation/" . $invitation->id,
                    ]));

                    // Email aur Telegram dono ke liye title/budget pehle nikal liya
                    $br = $buyerRequestId ? BuyerRequest::find($buyerRequestId) : null;
                    $projectTitle = $br ? $br->title : 'A New Project';
                    $projectBudget = $br ? "\${$br->price}" : 'TBD';

                    if ($expertUser->email) {
                        $this->sendEmail(
                            $expertUser->email,
                            $expertUser->fname . ' ' . $expertUser->lname,
                            "🎯 Job Invitation from {$senderName} | GrapeTask",
                            "You've Been Personally Invited to a Project! 🎯",
                            "<p>Hello <strong>{$expertUser->fname}</strong>,</p>
                             <p><strong>{$senderName}</strong> has personally selected you for an exciting project on GrapeTask!</p>
                             <table width='100%' style='background:#FFFDF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                               <tr><td style='padding:4px 0;'><strong>Project:</strong></td><td>{$projectTitle}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Budget:</strong></td><td>{$projectBudget}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Invited By:</strong></td><td>{$senderName}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#FF9800;font-weight:700;'>Awaiting Your Response</span></td></tr>
                             </table>
                             <p>This is a personal invite — review the project details and respond before it expires! ⚡</p>",
                            'Accept or Review Invitation',
                            url('/invitations/' . $invitation->id),
                            '#FF9800'
                        );
                    }

                    // ── TELEGRAM ADMIN NOTIFICATION (Job Invitation Sent) ──
                    try {
                        $telegramToken = '8657065866:AAGeHqDD9OLvdeRJTXBJlSScYMcRHn_vzPk';
                        $telegramChatIds = '5920449511,8754383931';
                        if (!empty($telegramToken) && !empty($telegramChatIds)) {
                            $chatIds = array_unique(explode(',', $telegramChatIds));
                            
                            $telegramMessage = "📩 <b>New Job Invitation Sent!</b>\n";
                            $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                            $telegramMessage .= "👨‍💼 <b>Sent By:</b> {$senderName}\n";
                            $telegramMessage .= "👨‍💻 <b>Invited Expert:</b> {$expertUser->fname} " . ($expertUser->lname ?? '') . "\n";
                            $telegramMessage .= "📌 <b>Project:</b> {$projectTitle}\n";
                            $telegramMessage .= "💰 <b>Budget:</b> {$projectBudget}\n";
                            $telegramMessage .= "📋 <b>Invitation ID:</b> #{$invitation->id}\n";
                            $telegramMessage .= "🔗 <a href='" . url('/invitations/' . $invitation->id) . "'>View Invitation</a>";

                            foreach ($chatIds as $chatId) {
                                $chatId = trim($chatId);
                                if (!empty($chatId)) {
                                    \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                        'chat_id' => $chatId,
                                        'text' => $telegramMessage,
                                        'parse_mode' => 'HTML',
                                        'disable_web_page_preview' => true,
                                    ]);
                                }
                            }
                        }
                    } catch (\Exception $e) { Log::error('TG fail', ['error' => $e->getMessage()]); }
                    // ─────────────────────────────────────────────────────────

                }
            } catch (\Exception $e) {
                Log::error('Job Invitation email failed', ['error' => $e->getMessage()]);
            }

            return response()->json(['status' => true, 'message' => 'Job invitation sent successfully', 'data' => $invitation], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 9. VERIFY PAYMENT (Admin approves/rejects payment)
    //    Emails: Seller (project started), Client (approved/rejected), BD (assigned)
    // ═══════════════════════════════════════════════════════════════
    public function verifyPayment(Request $request, $id)
    {
        $request->validate(['status' => 'required|string']);

        try {
            $order  = Order::findOrFail($id);
            $offer  = Offer::find($order->offer_id);
            if (!$offer) return response()->json(['status' => false, 'message' => 'Offer not found'], 404);

            $status = $request->status;
            $order->status = $status;

            if (in_array($status, ['verified', 'Project Started'])) {
                $order->payment_verified = true;
                $order->payment_held     = true;
                $offer->status           = 'Project Started';

                if (is_null($order->seller_id) && !is_null($offer->expert_id)) {
                    $order->seller_id = $offer->expert_id;
                }

                // ── Seller email ─────────────────────────────────────────
                if (!is_null($order->seller_id)) {
                    $seller = Users::find($order->seller_id);
                    if ($seller) {
                        Notification::send($seller, new PaymentVerifiedNotification($order, 'seller'));
                        if ($seller->email) {
                            $this->sendEmail(
                                $seller->email,
                                $seller->fname . ' ' . $seller->lname,
                                "🚀 Project Started — Order #{$order->id} | GrapeTask",
                                "Payment Verified — Your Project Has Started! 🚀",
                                "<p>Hello <strong>{$seller->fname}</strong>,</p>
                                 <p>Great news! The client's payment for <strong>Order #{$order->id}</strong> has been verified by GrapeTask Admin. Your project is now officially underway!</p>
                                 <table width='100%' style='background:#F0F4FF;border-radius:8px;padding:16px;border-left:4px solid #3F51B5;margin:16px 0;'>
                                   <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Amount:</strong></td><td>\${$order->price}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#4CAF50;font-weight:700;'>Project Started ✅</span></td></tr>
                                 </table>
                                 <p>Deliver your best work and maintain open communication with your client. You've got this! 💪</p>",
                                'View Project Details',
                                url('/orders/' . $order->id),
                                '#3F51B5'
                            );
                        }
                    }
                } else {
                    // No seller yet — notify BD
                    $bd = Users::find($order->bd_id);
                    if ($bd) {
                        Notification::send($bd, new MyNotification([
                            'from_name'  => 'Admin',
                            'email_type' => 'order',
                            'message'    => "Payment verified for Order #{$order->id}. Please assign an expert.",
                        ]));
                        if ($bd->email) {
                            $this->sendEmail(
                                $bd->email,
                                $bd->fname . ' ' . $bd->lname,
                                "⚠️ Action Needed: Assign Expert — Order #{$order->id} | GrapeTask",
                                "Payment Verified — Please Assign an Expert ⚠️",
                                "<p>Hello <strong>{$bd->fname}</strong>,</p>
                                 <p>The Admin has verified payment for <strong>Order #{$order->id}</strong>. However, no expert has been assigned yet.</p>
                                 <table width='100%' style='background:#FFFBF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                                   <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Amount:</strong></td><td>\${$order->price}</td></tr>
                                   <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#FF9800;font-weight:700;'>Needs Expert Assignment</span></td></tr>
                                 </table>
                                 <p>Please log in and assign a qualified expert to this order immediately to avoid delays.</p>",
                                'Assign Expert Now',
                                url('/orders/' . $order->id),
                                '#FF9800'
                            );
                        }
                    }
                }

                // ── Client email ─────────────────────────────────────────
                $client = Users::find($order->client_id);
                if ($client) {
                    Notification::send($client, new PaymentVerifiedNotification($order, 'client'));
                    if ($client->email) {
                        $this->sendEmail(
                            $client->email,
                            $client->fname . ' ' . $client->lname,
                            "✅ Payment Verified — Project Has Started! | GrapeTask",
                            "Your Payment Is Approved — Project Started! ✅",
                            "<p>Dear <strong>{$client->fname}</strong>,</p>
                             <p>Wonderful news! Your payment for <strong>Order #{$order->id}</strong> has been successfully verified by GrapeTask Administration.</p>
                             <table width='100%' style='background:#F0FFF4;border-radius:8px;padding:16px;border-left:4px solid #4CAF50;margin:16px 0;'>
                               <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Amount:</strong></td><td>\${$order->price}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#4CAF50;font-weight:700;'>Project Started ✅</span></td></tr>
                             </table>
                             <p>Your project is now officially in progress. You can track updates from your dashboard. Thank you for trusting GrapeTask! 🙏</p>",
                            'Track My Project',
                            url('/orders/' . $order->id),
                            '#4CAF50'
                        );
                    }
                }

            } elseif ($status === 'cancelled') {
                $order->payment_verified = true;
                $order->payment_held     = false;
                $offer->status           = 'cancelled';

                $client = Users::find($order->client_id);
                if ($client) {
                    Notification::send($client, new MyNotification([
                        'from_name'  => 'Admin',
                        'email_type' => 'order',
                        'message'    => "Your payment for Order #{$order->id} was rejected.",
                    ]));
                    if ($client->email) {
                        $this->sendEmail(
                            $client->email,
                            $client->fname . ' ' . $client->lname,
                            "❌ Payment Rejected — Order #{$order->id} | GrapeTask",
                            "Payment Could Not Be Verified ❌",
                            "<p>Dear <strong>{$client->fname}</strong>,</p>
                             <p>We regret to inform you that your payment for <strong>Order #{$order->id}</strong> could not be verified by our Admin team and has been rejected.</p>
                             <table width='100%' style='background:#FFF5F5;border-radius:8px;padding:16px;border-left:4px solid #F44336;margin:16px 0;'>
                               <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Amount:</strong></td><td>\${$order->price}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#F44336;font-weight:700;'>Payment Rejected ❌</span></td></tr>
                             </table>
                             <p>If you believe this is an error, please contact our support team with your payment receipt. We are here to help! 💬</p>",
                            'Contact Support',
                            url('/support'),
                            '#F44336'
                        );
                    }
                }
            }

            $order->save();
            $offer->save();

            return response()->json([
                'status'  => true,
                'message' => $status === 'cancelled' ? 'Payment rejected.' : 'Payment approved — Project Started!',
                'data'    => $order,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 10. SUBMIT ORDER (Expert submits work)
    // ═══════════════════════════════════════════════════════════════
    public function submitOrder(Request $request)
    {
        $request->validate([
            'offer_id'         => 'required|exists:offers,id',
            'delivery_message' => 'nullable|string|max:255',
            'has_files'        => 'nullable|boolean',
        ]);
        $user = auth()->user();
        try {
            $order = $this->orderService->submitOrder($user, $request->all());
            return response()->json([
                'status'  => true,
                'message' => 'Order submitted successfully',
                'data'    => ['order' => $order, 'next_step' => $order->status === 'awaiting_files' ? 'upload_files' : 'completed'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function canSubmitOrder(Request $request)
    {
        $request->validate(['offer_id' => 'required|exists:offers,id']);
        try {
            $order = Order::where('offer_id', $request->offer_id)->first();
            if (!$order) return response()->json(['can_submit' => false, 'reason' => 'Order not found']);
            return response()->json(['status' => true, 'data' => OrderService::canSubmitOrder($order)]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 11. MARK FILES UPLOADED (Expert uploads deliverable files)
    //     Emails: BD (work submitted, please review)
    // ═══════════════════════════════════════════════════════════════
   public function markFilesUploaded(Request $request)
    {
        $request->validate(['offer_id' => 'required|exists:offers,id']);
        
        $user  = auth()->user();
        $offer = Offer::findOrFail($request->offer_id);
        // Order ke sath zaroori relations load karein
        $order = Order::where('offer_id', $offer->id)->firstOrFail();

        try {
            // 1. Seller Check
            if ((int)$user->id !== (int)$order->seller_id) {
                return response()->json(['status' => false, 'message' => 'Only the seller can mark files as uploaded'], 403);
            }

            // 2. Service Call (Status logic yahan handle hogi)
            $this->orderService->markFilesUploaded($order);

            // Refresh order to get updated status
            $order->refresh();

            // 3. BD notification + EMAIL
            if ($order->bd_id) {
                $bd = Users::find($order->bd_id);
                if ($bd) {
                    $bd->notify(new WorkSubmittedNotification($order, $user));

                    if ($bd->email) {
                        $this->sendEmail(
                            $bd->email,
                            $bd->fname . ' ' . $bd->lname,
                            "📁 Work Submitted — Review Required | Order #{$order->id} | GrapeTask",
                            "Expert Has Submitted Work — Your Review Needed! 📁",
                            "<p>Hello <strong>{$bd->fname}</strong>,</p>
                             <p>The expert <strong>{$user->fname} {$user->lname}</strong> has submitted all deliverable files for <strong>Order #{$order->id}</strong> and is awaiting your review.</p>
                             <table width='100%' style='background:#F0F4FF;border-radius:8px;padding:16px;border-left:4px solid #3F51B5;margin:16px 0;'>
                               <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Expert:</strong></td><td>{$user->fname} {$user->lname}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Submitted At:</strong></td><td>" . now()->format('d M Y, h:i A') . "</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Current Status:</strong></td><td><span style='color:#3F51B5;font-weight:700;'>{$order->status}</span></td></tr>
                             </table>
                             <p>Please review the submitted files and either approve them for client delivery or request revisions from the expert.</p>",
                            'Review Submitted Work',
                            url('/orders/' . $order->id),
                            '#3F51B5'
                        );
                    }
                }
            }

            return response()->json([
                'status' => true, 
                'message' => 'Files uploaded successfully and BD notified', 
                'data' => [
                    'order_id' => $order->id,
                    'new_status' => $order->status
                ]
            ]);

        } catch (\Exception $e) {
            // Agar service exception throw kare toh message catch karein
            return response()->json([
                'status' => false, 
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function uploadChunk(Request $request)
    {
        $request->validate([
            'chunk'        => 'required|file',
            'chunk_index'  => 'required|integer',
            'total_chunks' => 'required|integer',
            'file_name'    => 'required|string',
            'offer_id'     => 'required|exists:offers,id',
        ]);
        $user = auth()->user();
        try {
            $result = $this->orderService->handleChunkUpload($request->all(), $user);
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 400);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 12. BD APPROVE DELIVERY (BD reviews expert's work)
    //     Emails: Client (work delivered), Expert (revision requested)
    // ═══════════════════════════════════════════════════════════════
    public function bdApproveDelivery(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id'       => 'required|exists:orders,id',
                'action'         => 'required|in:approve_and_submit_to_client,request_revision',
                'bd_notes'       => 'nullable|string',
                'revision_notes' => 'required_if:action,request_revision|string|min:10',
            ]);

            $user = auth()->user();
            if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

            $order = Order::with(['seller', 'client'])->findOrFail($validated['order_id']);

            if ((int)$user->id !== (int)$order->bd_id) {
                return response()->json(['status' => false, 'message' => 'Only the BD can review this work'], 403);
            }
            if ($order->status !== 'submitted_to_bd') {
                return response()->json(['status' => false, 'message' => 'No pending work to review'], 400);
            }

            if ($validated['action'] === 'approve_and_submit_to_client') {
                $order->update([
                    'status'         => 'Delivered',
                    'bd_notes'       => $validated['bd_notes'] ?? 'Approved by BD and delivered to client.',
                    'bd_approved_at' => now(),
                    'delivered_at'   => now(),
                ]);
                Offer::where('id', $order->offer_id)->update(['status' => 'Delivered']);

                // ── CLIENT notification + EMAIL ──────────────────────────
                $this->notifyBuyer($order, $user);

                $client = Users::find($order->client_id);
                if ($client && $client->email) {
                    $this->sendEmail(
                        $client->email,
                        $client->fname . ' ' . $client->lname,
                        "📦 Your Order Has Been Delivered! — Order #{$order->id} | GrapeTask",
                        "Your Order Is Delivered! 📦",
                        "<p>Dear <strong>{$client->fname}</strong>,</p>
                         <p>We are excited to inform you that the work for <strong>Order #{$order->id}</strong> has been reviewed and approved by your Business Developer, and is now officially delivered to you!</p>
                         <table width='100%' style='background:#F0FFF4;border-radius:8px;padding:16px;border-left:4px solid #4CAF50;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Delivered At:</strong></td><td>" . now()->format('d M Y, h:i A') . "</td></tr>
                           <tr><td style='padding:4px 0;'><strong>BD Notes:</strong></td><td>" . ($validated['bd_notes'] ?? 'Approved ✅') . "</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#4CAF50;font-weight:700;'>Delivered ✅</span></td></tr>
                         </table>
                         <p>Please review the delivered work and mark the order as complete — or request a revision if anything needs adjustment.</p>",
                        'Review & Complete Order',
                        url('/orders/' . $order->id),
                        '#4CAF50'
                    );
                }
                $message = 'Work approved and delivered to client';

            } else {
                $order->update([
                    'status'                      => 'bd_revision_requested',
                    'bd_revision_notes'           => $validated['revision_notes'],
                    'bd_revision_requested_at'    => now(),
                ]);
                Offer::where('id', $order->offer_id)->update(['status' => 'bd_revision_requested']);

                // ── EXPERT notification + EMAIL ──────────────────────────
                Notification::send($order->seller, new MyNotification([
                    'from_name'  => $user->username,
                    'email_type' => 'bd_revision_requested',
                    'message'    => 'BD requested revisions for Order #' . $order->id,
                    'link'       => url("/orders/{$order->id}"),
                ]));

                if ($order->seller && $order->seller->email) {
                    $this->sendEmail(
                        $order->seller->email,
                        $order->seller->fname . ' ' . $order->seller->lname,
                        "🔁 Revision Requested by BD — Order #{$order->id} | GrapeTask",
                        "BD Has Requested a Revision 🔁",
                        "<p>Hello <strong>{$order->seller->fname}</strong>,</p>
                         <p>Your Business Developer, <strong>{$user->fname} {$user->lname}</strong>, has reviewed your submitted work for <strong>Order #{$order->id}</strong> and is requesting a revision.</p>
                         <table width='100%' style='background:#FFFBF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#FF9800;font-weight:700;'>Revision Requested</span></td></tr>
                         </table>
                         <p><strong>Revision Notes:</strong></p>
                         <div style='background:#FFFBF0;border-left:4px solid #FF9800;padding:12px 16px;border-radius:6px;font-style:italic;color:#555;'>
                           {$validated['revision_notes']}
                         </div>
                         <p style='margin-top:16px;'>Please address the feedback and resubmit your work at the earliest. Thank you!</p>",
                        'View Revision Details',
                        url('/orders/' . $order->id),
                        '#FF9800'
                    );
                }
                $message = 'Revision requested from expert';
            }

            return response()->json(['status' => true, 'message' => $message, 'data' => $order], 200);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

public function completeOrder(Request $request)
{
    try {
        $validated = $request->validate([
            'order_id'       => 'required|exists:orders,id',
            'expert_rating'  => 'nullable|integer|between:1,5',
            'expert_comment' => 'nullable|string',
            'bd_rating'      => 'nullable|integer|between:1,5',
            'bd_comment'     => 'nullable|string',
        ]);
 
        $user  = auth()->user();
        $order = Order::with(['gig', 'seller'])->findOrFail($validated['order_id']);
 
        if ((int)$user->id !== (int)$order->client_id && (int)$user->id !== (int)$order->bd_id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }
 
        return DB::transaction(function () use ($order, $request, $user) {
 
            // ── Ratings ───────────────────────────────────────────────
            if (!empty($request->expert_rating)) {
                Rating::updateOrCreate(
                    ['order_id' => $order->id, 'seller_id' => $order->seller_id, 'user_id' => $user->id],
                    ['ratings' => $request->expert_rating, 'comments' => $request->expert_comment, 'gig_id' => $order->gig_id]
                );
                $this->updateGigRating($order->gig_id);
            }
 
            if (!empty($request->bd_rating) && $order->bd_id) {
                Rating::updateOrCreate(
                    ['order_id' => $order->id, 'seller_id' => $order->bd_id, 'user_id' => $user->id],
                    ['ratings' => $request->bd_rating, 'comments' => $request->bd_comment, 'gig_id' => $order->gig_id]
                );
            }
 
            // ── Payment Distribution ──────────────────────────────────
            if (!$order->payment_distributed && $order->status !== 'Completed') {
 
                $offer = Offer::find($order->offer_id);
                if ($offer) $offer->update(['status' => 'Completed']);
 
                $order->update(['status' => 'Completed', 'completed_at' => now()]);
 
                $totalAmount        = (float) $order->price;
                $platformCommission = round($totalAmount * 0.10, 2);
                $bdCommission       = $order->bd_id ? round($totalAmount * 0.20, 2) : 0;
                $freelancerAmount   = $totalAmount - $platformCommission - $bdCommission;
 
                // Transactions
                Transaction::create([
                    'user_id'     => $order->client_id,
                    'order_id'    => $order->id,
                    'type'        => 'spend',
                    'amount'      => $totalAmount,
                    'description' => "Payment for order #{$order->id}",
                    'status'      => 'completed',
                ]);
 
                if ($order->seller_id) {
                    Users::where('id', $order->seller_id)->increment('wallet_balance', $freelancerAmount);
                    Transaction::create([
                        'user_id'     => $order->seller_id,
                        'order_id'    => $order->id,
                        'type'        => 'credit',
                        'amount'      => $freelancerAmount,
                        'description' => "Freelancer payout for order #{$order->id}",
                        'status'      => 'completed',
                    ]);
                }
 
                if ($bdCommission > 0 && $order->bd_id) {
                    Users::where('id', $order->bd_id)->increment('wallet_balance', $bdCommission);
                    Transaction::create([
                        'user_id'     => $order->bd_id,
                        'order_id'    => $order->id,
                        'type'        => 'bd_commission',
                        'amount'      => $bdCommission,
                        'description' => "BD commission for order #{$order->id}",
                        'status'      => 'completed',
                    ]);
                }
 
                Transaction::create([
                    'user_id'     => null,
                    'order_id'    => $order->id,
                    'type'        => 'platform_fee',
                    'amount'      => $platformCommission,
                    'description' => "Platform fee for order #{$order->id}",
                    'status'      => 'completed',
                ]);
 
                $order->update(['payment_distributed' => true]);
 
                // ── Notifications + Emails ────────────────────────────
                try {
                    $completedAt = now()->format('d M Y, h:i A');
                    $logoUrl     = asset('assets/images/logo.png');
 
                    // ─────────────────────────────────────────
                    // EMAIL 1 — EXPERT: Earnings Credited
                    // Shows: Project Total + breakdown (platform fee, BD commission, expert earnings)
                    // ─────────────────────────────────────────
                    if ($order->seller) {
                        $order->seller->notify(new OrderCompletedNotification($order, ['amount' => $freelancerAmount]));
 
                        if ($order->seller->email) {
                            $expertHtml = $this->buildOrderCompleteEmail(
                                logoUrl: $logoUrl,
                                greeting: 'Hello',
                                name: $order->seller->fname,
                                bannerText: 'Congratulations! Your earnings have been credited.',
                                intro: "Fantastic work! Order <strong style='color:#d4d4d8;'>#{$order->id}</strong> has been marked as completed by the client. Your earnings have been credited to your GrapeTask wallet.",
                                orderId: $order->id,
                                totalAmount: $totalAmount,
                                completedAt: $completedAt,
                                breakdownRows: [
                                    ['label' => 'Project Total',   'tag' => '',     'value' => '$' . number_format($totalAmount, 2),        'type' => 'normal'],
                                    ['label' => 'Platform Fee',    'tag' => '10%',  'value' => '- $' . number_format($platformCommission, 2), 'type' => 'deduct'],
                                    ['label' => 'BD Commission',   'tag' => '20%',  'value' => '- $' . number_format($bdCommission, 2),       'type' => 'deduct'],
                                    ['label' => 'Your Earnings',   'tag' => '70%',  'value' => '$' . number_format($freelancerAmount, 2),     'type' => 'highlight'],
                                ],
                                note: 'Keep up the great work and continue building your professional reputation on GrapeTask. Every completed order takes you closer to becoming a top-rated expert.',
                                ctaText: 'View My Wallet',
                                ctaUrl: url('/wallet')
                            );
 
                            $this->sendEmail(
                                $order->seller->email,
                                $order->seller->fname . ' ' . $order->seller->lname,
                                "Payment Credited — Order #{$order->id} Completed | GrapeTask",
                                "Order Completed — Your Earnings Are Credited!",
                                $expertHtml,
                                'View My Wallet',
                                url('/wallet'),
                                '#f0591f'
                            );
                        }
                    }
 
                    // ─────────────────────────────────────────
                    // EMAIL 2 — BD: Commission Credited
                    // Shows: Project Total + breakdown (platform fee, expert payout, BD commission)
                    // ─────────────────────────────────────────
                    if ($order->bd_id) {
                        $bdUser = Users::find($order->bd_id);
 
                        if ($bdUser) {
                            $bdUser->notify(new OrderCompletedNotification($order, ['amount' => $bdCommission]));
 
                            if ($bdUser->email) {
                                $bdHtml = $this->buildOrderCompleteEmail(
                                    logoUrl: $logoUrl,
                                    greeting: 'Hello',
                                    name: $bdUser->fname,
                                    bannerText: 'Congratulations! Your commission has been credited.',
                                    intro: "Excellent facilitation. Order <strong style='color:#d4d4d8;'>#{$order->id}</strong> has been successfully completed, and your BD commission has been added to your wallet.",
                                    orderId: $order->id,
                                    totalAmount: $totalAmount,
                                    completedAt: $completedAt,
                                    breakdownRows: [
                                        ['label' => 'Project Total',   'tag' => '',     'value' => '$' . number_format($totalAmount, 2),        'type' => 'normal'],
                                        ['label' => 'Platform Fee',    'tag' => '10%',  'value' => '- $' . number_format($platformCommission, 2), 'type' => 'deduct'],
                                        ['label' => 'Expert Payout',   'tag' => '70%',  'value' => '- $' . number_format($freelancerAmount, 2),   'type' => 'deduct'],
                                        ['label' => 'Your Commission', 'tag' => '20%',  'value' => '$' . number_format($bdCommission, 2),          'type' => 'highlight'],
                                    ],
                                    note: 'Great job connecting the right people. Your ability to match talent with opportunity is what makes GrapeTask thrive. Keep building your business with us.',
                                    ctaText: 'View My Wallet',
                                    ctaUrl: url('/wallet')
                                );
 
                                $this->sendEmail(
                                    $bdUser->email,
                                    $bdUser->fname . ' ' . $bdUser->lname,
                                    "Commission Credited — Order #{$order->id} Completed | GrapeTask",
                                    "Order Completed — Your Commission Is Credited!",
                                    $bdHtml,
                                    'View My Wallet',
                                    url('/wallet'),
                                    '#f0591f'
                                );
                            }
                        }
                    }
 
                    // ─────────────────────────────────────────
                    // EMAIL 3 — CLIENT: Order Complete / Thank You
                    // Shows: Full payment breakdown (expert, BD, platform, total)
                    // ─────────────────────────────────────────
                    $user->notify(new OrderCompletedNotification($order));
 
                    if ($user->email) {
                        $clientHtml = $this->buildOrderCompleteEmail(
                            logoUrl: $logoUrl,
                            greeting: 'Dear',
                            name: $user->fname,
                            bannerText: 'Congratulations! Your order has been completed successfully.',
                            intro: "Your order <strong style='color:#d4d4d8;'>#{$order->id}</strong> has been successfully completed. We hope you are fully satisfied with the results delivered by your expert.",
                            orderId: $order->id,
                            totalAmount: $totalAmount,
                            completedAt: $completedAt,
                            breakdownRows: [
                                ['label' => 'Expert Payout',   'tag' => '70%',  'value' => '$' . number_format($freelancerAmount, 2),   'type' => 'deduct'],
                                ['label' => 'BD Commission',   'tag' => '20%',  'value' => '$' . number_format($bdCommission, 2),        'type' => 'deduct'],
                                ['label' => 'Platform Fee',    'tag' => '10%',  'value' => '$' . number_format($platformCommission, 2),  'type' => 'deduct'],
                                ['label' => 'Total Amount Paid', 'tag' => '',   'value' => '$' . number_format($totalAmount, 2),          'type' => 'highlight'],
                            ],
                            note: 'Thank you for choosing GrapeTask. Your trust in our platform means everything to us. We look forward to serving you on your next project.',
                            ctaText: 'Leave a Review',
                            ctaUrl: url('/orders/' . $order->id . '/review')
                        );
 
                        $this->sendEmail(
                            $user->email,
                            $user->fname . ' ' . $user->lname,
                            "Order Completed Successfully — Order #{$order->id} | GrapeTask",
                            "Order Completed — Thank You!",
                            $clientHtml,
                            'Leave a Review',
                            url('/orders/' . $order->id . '/review'),
                            '#f0591f'
                        );
                    }
 
                } catch (\Exception $e) {
                    Log::error('Completion emails failed', ['error' => $e->getMessage()]);
                }
 
                return response()->json(['status' => true, 'message' => 'Order completed and payments distributed!'], 200);
            }
 
            return response()->json(['status' => true, 'message' => 'Ratings updated successfully'], 200);
        });
 
    } catch (Exception $e) {
        return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
    }
}
 
 
// ═══════════════════════════════════════════════════════════════
// HELPER — buildOrderCompleteEmail()
//
// Generates GrapeTask dark-theme HTML email with:
//   - Project Summary (Order ID, Total, Date)
//   - Payment Breakdown (dynamic rows with percentage tags)
//
// $breakdownRows each have:
//   'label' => string
//   'tag'   => string (e.g. '10%') or '' for no tag
//   'value' => string (e.g. '$350.00')
//   'type'  => 'normal' | 'deduct' | 'highlight'
//              normal    = white value
//              deduct    = muted gray value
//              highlight = orange bold value (user's own amount)
//
// Place this in your controller or a shared EmailHelper trait.
// ═══════════════════════════════════════════════════════════════
 
private function buildOrderCompleteEmail(
    string $logoUrl,
    string $greeting,
    string $name,
    string $bannerText,
    string $intro,
    int    $orderId,
    float  $totalAmount,
    string $completedAt,
    array  $breakdownRows,
    string $note,
    string $ctaText,
    string $ctaUrl
): string {
 
    // ── Project Summary Table ──────────────────────────────────
    $summaryHtml = "
    <p style='color:#52525b;font-size:10px;letter-spacing:0.1em;text-transform:uppercase;margin:18px 0 8px;font-weight:500;'>Project Summary</p>
    <table width='100%' cellpadding='0' cellspacing='0'
        style='background:#060910;border:1px solid rgba(255,255,255,0.06);border-radius:8px;overflow:hidden;margin-bottom:16px;font-size:13px;'>
        <tr>
            <td style='padding:12px 15px;color:#71717a;border-bottom:1px solid rgba(255,255,255,0.05);' width='50%'>Order ID</td>
            <td style='padding:12px 15px;color:#ffffff;font-weight:500;text-align:right;border-bottom:1px solid rgba(255,255,255,0.05);'>#{$orderId}</td>
        </tr>
        <tr>
            <td style='padding:12px 15px;color:#71717a;border-bottom:1px solid rgba(255,255,255,0.05);'>Project Total</td>
            <td style='padding:12px 15px;color:#ffffff;font-weight:500;text-align:right;border-bottom:1px solid rgba(255,255,255,0.05);'>$" . number_format($totalAmount, 2) . "</td>
        </tr>
        <tr>
            <td style='padding:12px 15px;color:#52525b;'>Completed At</td>
            <td style='padding:12px 15px;color:#52525b;font-size:12px;text-align:right;'>{$completedAt}</td>
        </tr>
    </table>";
 
    // ── Payment Breakdown Table ────────────────────────────────
    $rowsHtml    = '';
    $lastIndex   = count($breakdownRows) - 1;
 
    foreach ($breakdownRows as $i => $row) {
        $isLast      = ($i === $lastIndex);
        $borderStyle = $isLast ? '' : 'border-bottom:1px solid rgba(255,255,255,0.05);';
        $rowBg       = ($row['type'] === 'highlight') ? "background:rgba(240,89,31,0.05);" : '';
 
        // Tag HTML
        $tagHtml = '';
        if (!empty($row['tag'])) {
            $tagHtml = "<span style='display:inline-block;background:rgba(255,255,255,0.05);color:#71717a;font-size:10px;font-weight:600;padding:2px 6px;border-radius:4px;letter-spacing:0.05em;margin-left:6px;vertical-align:middle;'>{$row['tag']}</span>";
        }
 
        // Label color + style
        if ($row['type'] === 'highlight') {
            $labelStyle = "color:#d4d4d8;font-weight:500;";
            $tagHtml    = !empty($row['tag'])
                ? "<span style='display:inline-block;background:rgba(240,89,31,0.12);color:#f0591f;font-size:10px;font-weight:600;padding:2px 6px;border-radius:4px;letter-spacing:0.05em;margin-left:6px;vertical-align:middle;'>{$row['tag']}</span>"
                : '';
        } else {
            $labelStyle = "color:#71717a;";
        }
 
        // Value color + size
        if ($row['type'] === 'highlight') {
            $valueStyle = "color:#f0591f;font-size:17px;font-weight:700;text-align:right;";
        } elseif ($row['type'] === 'deduct') {
            $valueStyle = "color:#52525b;font-size:12px;text-align:right;";
        } else {
            $valueStyle = "color:#ffffff;font-weight:500;text-align:right;";
        }
 
        $rowsHtml .= "
        <tr style='{$rowBg}'>
            <td style='padding:12px 15px;{$labelStyle}{$borderStyle}' width='55%'>{$row['label']}{$tagHtml}</td>
            <td style='padding:12px 15px;{$valueStyle}{$borderStyle}'>{$row['value']}</td>
        </tr>";
    }
 
    $breakdownHtml = "
    <p style='color:#52525b;font-size:10px;letter-spacing:0.1em;text-transform:uppercase;margin:18px 0 8px;font-weight:500;'>Payment Breakdown</p>
    <table width='100%' cellpadding='0' cellspacing='0'
        style='background:#060910;border:1px solid rgba(255,255,255,0.06);border-radius:8px;overflow:hidden;margin-bottom:20px;font-size:13px;'>
        {$rowsHtml}
    </table>";
 
    // ── Full Email HTML ────────────────────────────────────────
    return "
    <div style='font-family:Arial,sans-serif;background-color:#020617;padding:32px 16px;'>
        <div style='max-width:600px;margin:0 auto;background:#0b0f1c;border:1px solid rgba(255,255,255,0.07);border-radius:12px;overflow:hidden;'>
 
            <!-- HEADER -->
            <div style='padding:24px 36px;border-bottom:1px solid rgba(255,255,255,0.06);text-align:center;'>
                <img src='{$logoUrl}' alt='GrapeTask' style='max-height:40px;display:inline-block;'>
            </div>
 
            <!-- BODY -->
            <div style='padding:32px 36px;'>
 
                <!-- Banner -->
                <div style='background:rgba(240,89,31,0.08);border:1px solid rgba(240,89,31,0.2);border-radius:8px;padding:13px 16px;margin-bottom:22px;'>
                    <p style='margin:0;color:#d4d4d8;font-size:13px;font-weight:500;'>{$bannerText}</p>
                </div>
 
                <!-- Greeting -->
                <p style='color:#ffffff;font-size:15px;font-weight:500;margin:0 0 9px;'>{$greeting} <strong>{$name}</strong>,</p>
 
                <!-- Intro -->
                <p style='color:#a1a1aa;font-size:13px;line-height:1.7;margin:0 0 20px;'>{$intro}</p>
 
                <!-- Project Summary -->
                {$summaryHtml}
 
                <!-- Payment Breakdown -->
                {$breakdownHtml}
 
                <!-- Note -->
                <p style='color:#71717a;font-size:12px;line-height:1.7;margin:0 0 24px;'>{$note}</p>
 
                <!-- CTA -->
                <div style='text-align:center;margin-bottom:24px;'>
                    <a href='{$ctaUrl}'
                        style='display:inline-block;background:#f0591f;color:#ffffff;font-size:13px;font-weight:600;padding:11px 26px;border-radius:8px;text-decoration:none;letter-spacing:0.03em;'>
                        {$ctaText}
                    </a>
                </div>
 
            </div>
 
            <!-- FOOTER -->
            <div style='border-top:1px solid rgba(255,255,255,0.05);padding:18px 36px;text-align:center;'>
                <p style='font-size:11px;color:#52525b;line-height:1.7;margin:0;'>
                    <strong style='color:#71717a;'>GrapeTask</strong> — Pakistan's First Freelance Marketplace.<br>
                    Empowering the 3rd largest growing freelance economy in the world.
                </p>
            </div>
 
        </div>
    </div>";
}
    // ═══════════════════════════════════════════════════════════════
    // 14. REQUEST REVISION (Client requests revision -> goes to BD)
    // ═══════════════════════════════════════════════════════════════
    public function requestRevision(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id'       => 'required|exists:orders,id',
                'revision_notes' => 'required|string|min:10',
            ]);

            $user = auth()->user();
            if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

            $order = Order::with(['seller', 'client', 'bd'])->findOrFail($validated['order_id']);

            if ($user->id !== $order->client_id && $user->id !== $order->bd_id) {
                return response()->json(['status' => false, 'message' => 'Only the client or BD can request revisions'], 403);
            }
            if (!in_array($order->status, ['Delivered', 'delivered', 'submitted', 'submitted_to_bd'])) {
                return response()->json(['status' => false, 'message' => 'Revision only for delivered orders'], 400);
            }

            $revisionCount = $order->revision_count + 1;
            $order->update([
                'status'                      => 'bd_revision_requested',
                'revision_notes'              => $validated['revision_notes'],
                'revision_count'              => $revisionCount,
                'last_revision_requested_at'  => now(),
            ]);

            if ($order->offer_id) Offer::where('id', $order->offer_id)->update(['status' => 'bd_revision_requested']);

            // ── BD notification + EMAIL ──────────────────────────────
            if ($order->bd) {
                try {
                    $clientName = $user->fname ?? 'Client';
                    Notification::send($order->bd, new MyNotification([
                        'from_name'  => $clientName,
                        'email_type' => 'revision_requested',
                        'message'    => "🔁 {$clientName} requested revision for Order #{$order->id}.",
                        'action_url' => "/orders/" . $order->id,
                    ]));
                } catch (\Exception $e) {
                    \Log::error("Failed sending in-app notification to BD: " . $e->getMessage());
                }

                if ($order->bd->email) {
                    $requesterName = $user->fname ?? 'Client';
                    $this->sendEmail(
                        $order->bd->email,
                        $order->bd->fname . ' ' . $order->bd->lname,
                        "🔁 Revision Requested by Client — Order #{$order->id} | GrapeTask",
                        "Client Requested a Revision 🔁",
                        "<p>Hello <strong>{$order->bd->fname}</strong>,</p>
                         <p>Client <strong>{$requesterName}</strong> has requested a revision on <strong>Order #{$order->id}</strong>.</p>
                         <p>As the Business Developer, please review the client's feedback and submit/forward it to the assigned Expert so they can start working on it.</p>
                         <table width='100%' style='background:#FFFBF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Revision #:</strong></td><td>{$revisionCount}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Client Feedback:</strong></td><td>{$validated['revision_notes']}</td></tr>
                         </table>
                         <p style='margin-top:16px;'>Please log in to your dashboard to forward this request to the Expert.</p>",
                        'Review Revision',
                        url('/orders/' . $order->id),
                        '#FF9800'
                    );
                }
            }

            return response()->json([
                'status'  => true,
                'message' => 'Revision requested successfully! Sent to Business Developer (BD) for review.',
                'data'    => ['order' => $order, 'revision_count' => $revisionCount],
            ], 200);

        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 14.b FORWARD REVISION TO EXPERT (BD forwards revision to Expert/Seller)
    // ═══════════════════════════════════════════════════════════════
    public function forwardRevisionToExpert(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id'       => 'required|exists:orders,id',
                'revision_notes' => 'required|string|min:10',
            ]);

            $user = auth()->user();
            if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

            $order = Order::with(['seller', 'client', 'bd'])->findOrFail($validated['order_id']);

            if ($user->id !== $order->bd_id && $user->role !== 'admin') {
                return response()->json(['status' => false, 'message' => 'Only the BD or Admin can forward revisions to the expert'], 403);
            }

            if ($order->status !== 'bd_revision_requested') {
                return response()->json(['status' => false, 'message' => 'Order must be in client-revision-requested phase to be forwarded'], 400);
            }

            $order->update([
                'status'                      => 'seller_revision_requested',
                'revision_notes'              => $validated['revision_notes'],
                'last_revision_requested_at'  => now(),
            ]);

            if ($order->offer_id) Offer::where('id', $order->offer_id)->update(['status' => 'seller_revision_requested']);

            // ── SELLER notification + EMAIL ──────────────────────────
            if ($order->seller) {
                try {
                    Notification::send($order->seller, new RevisionRequestedNotification($order, $validated['revision_notes']));
                } catch (\Exception $e) {
                    \Log::error("Failed sending Revision Notification: " . $e->getMessage());
                }

                try {
                    $bdName = $user->fname ?? 'BD Representative';
                    Notification::send($order->seller, new MyNotification([
                        'from_name'  => $bdName,
                        'email_type' => 'revision_requested',
                        'message'    => "🔁 BD {$bdName} forwarded a revision request for Order #{$order->id}.",
                        'action_url' => "/orders/" . $order->id,
                    ]));
                } catch (\Exception $e) {
                    \Log::error("Failed sending MyNotification to Expert: " . $e->getMessage());
                }

                if ($order->seller->email) {
                    $requesterName = $order->bd->fname ?? 'BD Representative';
                    $this->sendEmail(
                        $order->seller->email,
                        $order->seller->fname . ' ' . $order->seller->lname,
                        "🔁 Revision Forwarded — Order #{$order->id} | GrapeTask",
                        "Revision Requested by Client 🔁",
                        "<p>Hello <strong>{$order->seller->fname}</strong>,</p>
                         <p>Business Developer <strong>{$requesterName}</strong> has forwarded the Client's revision request for <strong>Order #{$order->id}</strong>.</p>
                         <table width='100%' style='background:#FFFBF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Revision #:</strong></td><td>{$order->revision_count}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Forwarded By:</strong></td><td>{$requesterName}</td></tr>
                         </table>
                         <p><strong>Revision Details:</strong></p>
                         <div style='background:#FFFBF0;border-left:4px solid #FF9800;padding:12px 16px;border-radius:6px;font-style:italic;color:#555;'>
                           {$validated['revision_notes']}
                         </div>
                         <p style='margin-top:16px;'>Please address this feedback promptly and resubmit the revised work. Your team is counting on you! 💪</p>",
                        'Work on Revision',
                        url('/orders/' . $order->id),
                        '#FF9800'
                    );
                }
            }

            return response()->json([
                'status'  => true,
                'message' => 'Revision successfully forwarded to Expert!',
                'data'    => ['order' => $order],
            ], 200);

        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 15. DISPUTE ORDER (Client disputes)
    //     Emails: Seller (dispute raised), Admins (admin alert)
    // ═══════════════════════════════════════════════════════════════
    public function disputeOrder(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id'          => 'required|exists:orders,id',
                'dispute_reason'    => 'required|string|min:10|max:1000',
                'dispute_evidence'  => 'nullable|array',
                'dispute_evidence.*'=> 'file|max:5120',
            ]);

            $user = auth()->user();
            if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

            $order = Order::with(['seller', 'client'])->findOrFail($validated['order_id']);

            if ($user->id !== $order->client_id && $user->id !== $order->bd_id) {
                return response()->json(['status' => false, 'message' => 'Only the client can dispute'], 403);
            }

            $allowedStatuses = ['Delivered', 'delivered', 'submitted', 'submitted_to_bd', 'revision_requested', 'In Revision'];
            if (!in_array($order->status, $allowedStatuses)) {
                return response()->json(['status' => false, 'message' => 'Order cannot be disputed in its current state'], 400);
            }

            $evidencePaths = [];
            if ($request->hasFile('dispute_evidence')) {
                foreach ($request->file('dispute_evidence') as $file) {
                    $path = $file->store('dispute-evidence/' . $order->id, 'public');
                    $evidencePaths[] = ['name' => $file->getClientOriginalName(), 'path' => $path, 'type' => $file->getClientMimeType(), 'size' => $file->getSize()];
                }
            }

            $order->update([
                'status'           => 'Disputed',
                'dispute_reason'   => $validated['dispute_reason'],
                'dispute_evidence' => $evidencePaths,
                'disputed_at'      => now(),
                'disputed_by'      => $user->id,
            ]);

            if ($order->offer_id) Offer::where('id', $order->offer_id)->update(['status' => 'Disputed']);

            // ── SELLER notification + EMAIL ──────────────────────────
            Notification::send($order->seller, new MyNotification([
                'from_name'  => $user->username,
                'email_type' => 'order_disputed',
                'message'    => 'Order #' . $order->id . ' has been disputed.',
                'link'       => url("/orders/{$order->id}"),
            ]));

            if ($order->seller && $order->seller->email) {
                $this->sendEmail(
                    $order->seller->email,
                    $order->seller->fname . ' ' . $order->seller->lname,
                    "⚠️ Order Disputed — Order #{$order->id} | GrapeTask",
                    "A Dispute Has Been Raised Against Your Order ⚠️",
                    "<p>Hello <strong>{$order->seller->fname}</strong>,</p>
                     <p>The client has raised a dispute for <strong>Order #{$order->id}</strong>. Our Admin team has been notified and will review the case.</p>
                     <table width='100%' style='background:#FFF5F5;border-radius:8px;padding:16px;border-left:4px solid #F44336;margin:16px 0;'>
                       <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                       <tr><td style='padding:4px 0;'><strong>Disputed By:</strong></td><td>{$user->fname} {$user->lname}</td></tr>
                       <tr><td style='padding:4px 0;'><strong>Status:</strong></td><td><span style='color:#F44336;font-weight:700;'>Disputed — Under Review</span></td></tr>
                     </table>
                     <p><strong>Dispute Reason:</strong></p>
                     <div style='background:#FFF5F5;border-left:4px solid #F44336;padding:12px 16px;border-radius:6px;color:#555;'>
                       {$validated['dispute_reason']}
                     </div>
                     <p style='margin-top:16px;'>GrapeTask Admin will contact you shortly. You may also contact our support team with any evidence. Please remain cooperative.</p>",
                    'View Dispute Details',
                    url('/orders/' . $order->id),
                    '#F44336'
                );
            }

            // ── ADMIN notifications + EMAIL ──────────────────────────
            $admins = Users::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                Notification::send($admin, new MyNotification([
                    'from_name'  => $user->username,
                    'email_type' => 'admin_order_disputed',
                    'message'    => "Admin Alert: Order #{$order->id} has been disputed.",
                    'link'       => url("/orders/{$order->id}"),
                ]));

                if ($admin->email) {
                    $this->sendEmail(
                        $admin->email,
                        $admin->fname . ' ' . $admin->lname,
                        "🚨 Admin Alert: Order Disputed — Order #{$order->id} | GrapeTask",
                        "Action Required: Order Dispute Needs Resolution 🚨",
                        "<p>Hello <strong>{$admin->fname}</strong>,</p>
                         <p>A client has raised a dispute that requires your immediate attention and resolution.</p>
                         <table width='100%' style='background:#FFF5F5;border-radius:8px;padding:16px;border-left:4px solid #F44336;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Order Amount:</strong></td><td>\${$order->price}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Client:</strong></td><td>{$user->fname} {$user->lname} ({$user->email})</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Seller:</strong></td><td>{$order->seller->fname} {$order->seller->lname}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Evidence Files:</strong></td><td>" . count($evidencePaths) . " file(s)</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Disputed At:</strong></td><td>" . now()->format('d M Y, h:i A') . "</td></tr>
                         </table>
                         <p><strong>Dispute Reason:</strong></p>
                         <div style='background:#FFF5F5;border-left:4px solid #F44336;padding:12px 16px;border-radius:6px;color:#555;'>
                           {$validated['dispute_reason']}
                         </div>",
                        'Resolve Dispute Now',
                        url('/admin/orders/' . $order->id . '/dispute'),
                        '#F44336'
                    );
                }
            }

            // Escrow hold
            if ($order->escrow_id) {
                try {
                    (new EscrowService())->holdFunds($order->escrow_id);
                } catch (Exception $e) {
                    Log::error('Escrow hold failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
                }
            }

            return response()->json([
                'status'  => true,
                'message' => 'Dispute raised. Admin will review your case.',
                'data'    => ['order' => $order, 'evidence_files' => count($evidencePaths)],
            ], 200);

        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 15b. CANCEL ORDER REQUEST (Client requests cancellation)
    //      Creates a dispute group chat in Help Dispute Center
    // ═══════════════════════════════════════════════════════════════
    public function cancelOrder(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id'      => 'required|exists:orders,id',
                'cancel_reason' => 'required|string|min:10|max:1000',
            ]);

            $user = auth()->user();
            if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

            $order = Order::with(['seller', 'client', 'bd'])->findOrFail($validated['order_id']);

            if ($user->id !== $order->client_id) {
                return response()->json(['status' => false, 'message' => 'Only the client can request order cancellation'], 403);
            }

            $allowedStatuses = ['active', 'project started', 'revision_requested', 'in revision', 'expert_assigned', 'awaiting_files', 'delivered', 'In Revision'];
            if (!in_array(strtolower($order->status), array_map('strtolower', $allowedStatuses))) {
                return response()->json(['status' => false, 'message' => 'Order cannot be cancelled in its current state'], 400);
            }

            // Create dispute ticket
            $dispute = \App\Models\Dispute::create([
                'user_id'     => $user->id,
                'order_id'    => $order->id,
                'issue_type'  => 'Cancellation Request',
                'description' => "Cancellation Request for Order #{$order->id}. Reason: " . $validated['cancel_reason'],
                'status'      => 'open'
            ]);

            // Create initial message
            \App\Models\DisputeMessage::create([
                'dispute_id'  => $dispute->id,
                'sender_id'   => $user->id,
                'sender_role' => 'user',
                'message'     => "🚨 CANCELLATION REQUESTED FOR ORDER #{$order->id}\n\nClient Reason:\n\"{$validated['cancel_reason']}\"\n\nThis room has been created for Client, Expert, BD and Admin to discuss and resolve this cancellation request.",
                'media'       => []
            ]);

            // Update order status to Disputed
            $order->update([
                'status'           => 'Disputed',
                'dispute_reason'   => 'Cancellation Request: ' . $validated['cancel_reason'],
                'disputed_at'      => now(),
                'disputed_by'      => $user->id,
            ]);

            if ($order->offer_id) \App\Models\Offer::where('id', $order->offer_id)->update(['status' => 'Disputed']);

            // Send notifications to Seller/Expert, BD and Admins
            $recipients = array_filter([$order->seller, $order->bd]);
            foreach ($recipients as $recipient) {
                if ($recipient) {
                    Notification::send($recipient, new MyNotification([
                        'from_name'  => $user->username,
                        'email_type' => 'order_disputed',
                        'message'    => 'Order #' . $order->id . ' cancellation requested by Client.',
                        'link'       => url("/orders/{$order->id}"),
                    ]));
                }
            }

            // Email to Expert/Seller
            if ($order->seller && $order->seller->email) {
                $this->sendEmail(
                    $order->seller->email,
                    $order->seller->fname . ' ' . $order->seller->lname,
                    "⚠️ Order Cancellation Requested — Order #{$order->id} | GrapeTask",
                    "A Cancellation Dispute Has Been Raised Against Your Order ⚠️",
                    "<p>Hello <strong>{$order->seller->fname}</strong>,</p>
                     <p>The client has requested cancellation for <strong>Order #{$order->id}</strong>. A group discussion has been created in the Dispute Center under Help to discuss this case.</p>
                     <p>Please log in and visit the Help page to participate in the conversation.</p>
                     <p><strong>Reason:</strong> {$validated['cancel_reason']}</p>",
                    'Go to Help/Dispute Center',
                    url('/help'),
                    '#F44336'
                );
            }

            // Email to BD
            if ($order->bd && $order->bd->email) {
                $this->sendEmail(
                    $order->bd->email,
                    $order->bd->fname . ' ' . $order->bd->lname,
                    "⚠️ Order Cancellation Requested — Order #{$order->id} | GrapeTask",
                    "Action Required: Order Cancellation Group discussion ⚠️",
                    "<p>Hello <strong>{$order->bd->fname}</strong>,</p>
                     <p>The client has requested cancellation for <strong>Order #{$order->id}</strong>. As the BD, your review and discussion is required.</p>
                     <p>Please log in and visit the Help page to participate in the conversation.</p>
                     <p><strong>Reason:</strong> {$validated['cancel_reason']}</p>",
                    'Go to Help/Dispute Center',
                    url('/help'),
                    '#F44336'
                );
            }

            // Send to Admin
            $admins = Users::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                Notification::send($admin, new MyNotification([
                    'from_name'  => $user->username,
                    'email_type' => 'admin_order_disputed',
                    'message'    => "Admin Alert: Cancellation requested for Order #{$order->id}",
                    'link'       => url("/orders/{$order->id}"),
                ]));
            }

            // Send Telegram alert to admins (matches DisputeController)
            $botToken = "8003162305:AAGGUNrChs9nZ52uSPrJ6r7vX1SNJkqTjmQ";
            $adminIds = ["5920449511", "8754383931"];
            $tgMessage = "🚨 *CANCELLATION REQUESTED (Order #{$order->id}):*\n\n" .
                         "🆔 *Dispute Ticket:* #{$dispute->id}\n" .
                         "👤 *Client:* {$user->fname} {$user->lname}\n" .
                         "🎓 *Expert:* " . ($order->seller ? $order->seller->fname : 'N/A') . "\n" .
                         "💼 *BD:* " . ($order->bd ? $order->bd->fname : 'N/A') . "\n" .
                         "📝 *Reason:* {$validated['cancel_reason']}";

            foreach ($adminIds as $adminId) {
                try {
                    \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                        'chat_id' => $adminId,
                        'text' => $tgMessage,
                        'parse_mode' => 'Markdown'
                    ]);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Telegram fail: " . $e->getMessage());
                }
            }

            return response()->json([
                'status'  => true,
                'message' => 'Cancellation dispute raised. Admin, Expert and BD have been notified. Please visit the Help section to discuss.',
                'ticket_id' => $dispute->id
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 16. RESOLVE DISPUTE (Admin resolves)
    //     Emails: Client (resolution outcome), Seller (resolution outcome)
    // ═══════════════════════════════════════════════════════════════
    public function resolveDispute(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id'      => 'required|exists:orders,id',
                'resolution'    => 'required|in:refund_buyer,award_seller,partial_refund',
                'admin_notes'   => 'required|string|min:10',
                'refund_amount' => 'required_if:resolution,partial_refund|numeric|min:0',
            ]);

            $user = auth()->user();
            if (!$user || $user->role !== 'admin') return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

            $order = Order::with(['seller', 'client'])->findOrFail($validated['order_id']);

            if ($order->status !== 'Disputed') {
                return response()->json(['status' => false, 'message' => 'Only disputed orders can be resolved'], 400);
            }

            $resolutionData = [
                'resolved_by' => $user->id, 'resolved_at' => now(),
                'resolution'  => $validated['resolution'],
                'admin_notes' => $validated['admin_notes'],
                'status'      => 'Completed',
            ];

            $resolutionMessage = '';
            if ($validated['resolution'] === 'refund_buyer') {
                $this->processRefund($order, $order->price);
                $resolutionData['status'] = 'Cancelled';
                $resolutionMessage = "Full refund of \${$order->price} has been issued to your account.";
            } elseif ($validated['resolution'] === 'award_seller') {
                $this->releaseFundsToSeller($order, $order->price);
                $resolutionMessage = "Full payment of \${$order->price} has been released to the seller.";
            } elseif ($validated['resolution'] === 'partial_refund') {
                $refundAmount = $validated['refund_amount'];
                if ($refundAmount >= $order->price) return response()->json(['status' => false, 'message' => 'Partial refund must be less than total'], 400);
                $this->processRefund($order, $refundAmount);
                $this->releaseFundsToSeller($order, $order->price - $refundAmount);
                $resolutionData['refund_amount'] = $refundAmount;
                $resolutionMessage = "Partial refund of \${$refundAmount} issued; remaining released to seller.";
            }

            $order->update($resolutionData);
            if ($order->offer_id) Offer::where('id', $order->offer_id)->update(['status' => $resolutionData['status']]);

            // ── CLIENT email ─────────────────────────────────────────
            if ($order->client && $order->client->email) {
                $this->sendEmail(
                    $order->client->email,
                    $order->client->fname . ' ' . $order->client->lname,
                    "✅ Dispute Resolved — Order #{$order->id} | GrapeTask",
                    "Your Dispute Has Been Resolved ✅",
                    "<p>Dear <strong>{$order->client->fname}</strong>,</p>
                     <p>GrapeTask Administration has reviewed and resolved the dispute for <strong>Order #{$order->id}</strong>.</p>
                     <table width='100%' style='background:#F0FFF4;border-radius:8px;padding:16px;border-left:4px solid #4CAF50;margin:16px 0;'>
                       <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                       <tr><td style='padding:4px 0;'><strong>Resolution:</strong></td><td>" . ucfirst(str_replace('_', ' ', $validated['resolution'])) . "</td></tr>
                       <tr><td style='padding:4px 0;'><strong>Outcome:</strong></td><td>{$resolutionMessage}</td></tr>
                     </table>
                     <p><strong>Admin Notes:</strong></p>
                     <div style='background:#F0FFF4;border-left:4px solid #4CAF50;padding:12px 16px;border-radius:6px;color:#555;'>
                       {$validated['admin_notes']}
                     </div>
                     <p style='margin-top:16px;'>Thank you for your patience. We hope to serve you better in the future! 🍇</p>",
                    'View Order Summary',
                    url('/orders/' . $order->id),
                    '#4CAF50'
                );
            }

            // ── SELLER email ─────────────────────────────────────────
            if ($order->seller && $order->seller->email) {
                $this->sendEmail(
                    $order->seller->email,
                    $order->seller->fname . ' ' . $order->seller->lname,
                    "✅ Dispute Resolved — Order #{$order->id} | GrapeTask",
                    "Dispute Resolution Update ✅",
                    "<p>Hello <strong>{$order->seller->fname}</strong>,</p>
                     <p>GrapeTask Administration has reviewed and resolved the dispute for <strong>Order #{$order->id}</strong>.</p>
                     <table width='100%' style='background:#F0F4FF;border-radius:8px;padding:16px;border-left:4px solid #3F51B5;margin:16px 0;'>
                       <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                       <tr><td style='padding:4px 0;'><strong>Resolution:</strong></td><td>" . ucfirst(str_replace('_', ' ', $validated['resolution'])) . "</td></tr>
                       <tr><td style='padding:4px 0;'><strong>Outcome:</strong></td><td>{$resolutionMessage}</td></tr>
                     </table>
                     <p><strong>Admin Notes:</strong></p>
                     <div style='background:#F0F4FF;border-left:4px solid #3F51B5;padding:12px 16px;border-radius:6px;color:#555;'>
                       {$validated['admin_notes']}
                     </div>
                     <p style='margin-top:16px;'>Thank you for your cooperation. Continue delivering great work on GrapeTask! 🚀</p>",
                    'View Order Summary',
                    url('/orders/' . $order->id),
                    '#3F51B5'
                );
            }

            return response()->json([
                'status'  => true,
                'message' => 'Dispute resolved successfully',
                'data'    => ['order' => $order, 'resolution' => $validated['resolution'], 'message' => $resolutionMessage],
            ], 200);

        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 17. REVIEW SUBMIT (Client rates expert + BD)
    //     Emails: Expert (rated), BD (rated), Client (confirmation)
    // ═══════════════════════════════════════════════════════════════
    public function reviewSubmit(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id'       => 'required|exists:orders,id',
                'offer_id'       => 'nullable|exists:offers,id',
                'reviewer_role'  => 'nullable|string',
                'expert_rating'  => 'required|integer|between:1,5',
                'expert_comment' => 'required|string',
                'bd_rating'      => 'required|integer|between:1,5',
                'bd_comment'     => 'required|string',
            ]);

            $order      = Order::findOrFail($request->order_id);
            $client     = auth()->user();
            $clientName = $client->fname ?? 'Client';

            $expertUser = $order->seller_id ? Users::find($order->seller_id) : null;
            $expertName = $expertUser ? ($expertUser->fname ?? 'Expert') : 'Expert';

            $bdUser = $order->bd_id ? Users::find($order->bd_id) : null;
            $bdName = $bdUser ? ($bdUser->fname ?? 'Business Developer') : 'Business Developer';

            Rating::updateOrCreate(
                ['order_id' => $order->id, 'seller_id' => $order->seller_id, 'user_id' => $client->id],
                ['ratings' => $request->expert_rating, 'comments' => $request->expert_comment, 'gig_id' => $order->gig_id]
            );
            if ($order->bd_id) {
                Rating::updateOrCreate(
                    ['order_id' => $order->id, 'seller_id' => $order->bd_id, 'user_id' => $client->id],
                    ['ratings' => $request->bd_rating, 'comments' => $request->bd_comment, 'gig_id' => $order->gig_id]
                );
            }
            $this->updateGigRating($order->gig_id);

            $stars = fn($n) => str_repeat('⭐', $n);

            // ── EXPERT notification + EMAIL ──────────────────────────
            try {
                if ($expertUser) {
                    Notification::send($expertUser, new MyNotification([
                        'from_name'  => $clientName,
                        'email_type' => 'new_review',
                        'message'    => "🌟 {$clientName} gave you {$request->expert_rating} Stars for Order #{$order->id}!",
                        'action_url' => "/order/" . $order->id,
                    ]));

                    if ($expertUser->email) {
                        $this->sendEmail(
                            $expertUser->email,
                            $expertUser->fname . ' ' . $expertUser->lname,
                            "🌟 You Got a {$request->expert_rating}-Star Review! — Order #{$order->id} | GrapeTask",
                            "New Review Received — {$request->expert_rating} Stars! 🌟",
                            "<p>Hello <strong>{$expertName}</strong>,</p>
                             <p><strong>{$clientName}</strong> has rated your work for <strong>Order #{$order->id}</strong>.</p>
                             <table width='100%' style='background:#FFFDF0;border-radius:8px;padding:16px;border-left:4px solid #FFC107;margin:16px 0;'>
                               <tr><td style='padding:4px 0;'><strong>Your Rating:</strong></td><td><span style='font-size:20px;'>{$stars($request->expert_rating)}</span> ({$request->expert_rating}/5)</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Reviewed By:</strong></td><td>{$clientName}</td></tr>
                             </table>
                             <p><strong>Client's Comment:</strong></p>
                             <div style='background:#FFFDF0;border-left:4px solid #FFC107;padding:12px 16px;border-radius:6px;font-style:italic;color:#555;'>
                               \"{$request->expert_comment}\"
                             </div>
                             <p style='margin-top:16px;'>Great reviews build your reputation on GrapeTask. Keep delivering excellence! 🚀</p>",
                            'View My Profile & Reviews',
                            url('/profile'),
                            '#FFC107'
                        );
                    }
                }
            } catch (\Exception $e) {
                Log::error('Expert review email failed', ['error' => $e->getMessage()]);
            }

            // ── BD notification + EMAIL ──────────────────────────────
            try {
                if ($bdUser) {
                    Notification::send($bdUser, new MyNotification([
                        'from_name'  => $clientName,
                        'email_type' => 'new_review',
                        'message'    => "🌟 {$clientName} gave you {$request->bd_rating} Stars for Order #{$order->id}!",
                        'action_url' => "/orders/" . $order->id,
                    ]));

                    if ($bdUser->email) {
                        $this->sendEmail(
                            $bdUser->email,
                            $bdUser->fname . ' ' . $bdUser->lname,
                            "🌟 You Got a {$request->bd_rating}-Star Review! — Order #{$order->id} | GrapeTask",
                            "Client Rated Your BD Services — {$request->bd_rating} Stars! 🌟",
                            "<p>Hello <strong>{$bdName}</strong>,</p>
                             <p><strong>{$clientName}</strong> has rated your Business Development services for <strong>Order #{$order->id}</strong>.</p>
                             <table width='100%' style='background:#FFFDF0;border-radius:8px;padding:16px;border-left:4px solid #FFC107;margin:16px 0;'>
                               <tr><td style='padding:4px 0;'><strong>Your Rating:</strong></td><td><span style='font-size:20px;'>{$stars($request->bd_rating)}</span> ({$request->bd_rating}/5)</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Reviewed By:</strong></td><td>{$clientName}</td></tr>
                             </table>
                             <p><strong>Client's Comment:</strong></p>
                             <div style='background:#FFFDF0;border-left:4px solid #FFC107;padding:12px 16px;border-radius:6px;font-style:italic;color:#555;'>
                               \"{$request->bd_comment}\"
                             </div>
                             <p style='margin-top:16px;'>Excellent reviews strengthen your BD profile. Keep facilitating great deals on GrapeTask! 💼</p>",
                            'View My BD Profile',
                            url('/profile'),
                            '#FFC107'
                        );
                    }
                }
            } catch (\Exception $e) {
                Log::error('BD review email failed', ['error' => $e->getMessage()]);
            }

            // ── CLIENT confirmation notification + EMAIL ─────────────
            try {
                if ($client) {
                    Notification::send($client, new MyNotification([
                        'from_name'  => 'System',
                        'email_type' => 'review_submitted',
                        'message'    => "✅ Your review for Order #{$order->id} was submitted successfully!",
                        'action_url' => "/order/" . $order->id,
                    ]));

                    if ($client->email) {
                        $this->sendEmail(
                            $client->email,
                            $client->fname . ' ' . $client->lname,
                            "✅ Review Submitted — Order #{$order->id} | GrapeTask",
                            "Thank You for Your Review! ✅",
                            "<p>Dear <strong>{$clientName}</strong>,</p>
                             <p>Your reviews have been successfully submitted for <strong>Order #{$order->id}</strong>. Your feedback helps the GrapeTask community grow!</p>
                             <table width='100%' style='background:#F0FFF4;border-radius:8px;padding:16px;border-left:4px solid #4CAF50;margin:16px 0;'>
                               <tr><td style='padding:4px 0;'><strong>Expert ({$expertName}):</strong></td><td>{$stars($request->expert_rating)} {$request->expert_rating}/5</td></tr>
                               <tr><td style='padding:4px 0;'><strong>BD ({$bdName}):</strong></td><td>{$stars($request->bd_rating)} {$request->bd_rating}/5</td></tr>
                               <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                             </table>
                             <p>Thank you for being a valued member of GrapeTask. We hope to see you again soon! 🍇</p>",
                            'Find More Services',
                            url('/browse'),
                            '#4CAF50'
                        );
                    }
                }
            } catch (\Exception $e) {
                Log::error('Client review confirmation email failed', ['error' => $e->getMessage()]);
            }

            return response()->json(['status' => true, 'message' => 'Reviews saved and notifications sent!'], 200);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Something went wrong: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // REMAINING METHODS (no new notifications needed)
    // ═══════════════════════════════════════════════════════════════
    public function listExperts()
    {
        try {
            $experts = Users::where('role', 'expert/freelancer')->select('id', 'fname', 'lname', 'image')->get();
            return response()->json($experts, 200);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    public function listBds()
    {
        try {
            $bds = Users::where('role', 'bidder/company representative/middleman')->get();
            return response()->json($bds, 200);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    public function offerRequestList()
    {
        try {
            $data = Offer::with('offers', 'buyer', 'gig')->get();
            return response(['status' => true, 'message' => 'All Offer Requests retrieved successfully', 'data' => $data], 200);
        } catch (Exception $e) {
            return response(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    public function buyerOfferList(Request $request)
    {
        $user      = auth()->user();
        $requestId = $request->query('requestId');
        try {
            $query = Offer::whereIn('status', ['pending', 'expert_assigned'])->with(['business', 'gig']);
            if ($requestId) $query->where('buyer_request_id', $requestId);
            else $query->where('buyer_id', $user->id);
            return response(['status' => true, 'message' => 'Offers retrieved', 'data' => $query->latest()->get()], 200);
        } catch (\Exception $e) {
            return response(['status' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    public function AssignOrderToExpert(Request $request)
    {
        $validatedData = $request->validate([
            'offerId'         => 'required|exists:offers,id',
            'bdOrderId'       => 'required|exists:orders,id',
            'assignmentNotes' => 'nullable|string',
        ]);
        $expertOffer = Offer::findOrFail($validatedData['offerId']);
        $order       = Order::findOrFail($validatedData['bdOrderId']);
        $order->seller_id        = $expertOffer->user_id;
        $order->assignment_notes = $validatedData['assignmentNotes'] ?? null;
        if (!$order->save()) return response()->json(['status' => false, 'message' => 'Failed to assign expert.'], 500);
        $expertOffer->status = 'Accepted';
        if (!$expertOffer->save()) {
            $order->seller_id = null; $order->save();
            return response()->json(['status' => false, 'message' => 'Failed updating offer status.'], 500);
        }
        return response()->json(['status' => true, 'message' => 'Expert assigned.', 'order' => $order]);
    }

    public function uploadSingleLargeFile(Request $request)
    {
        $request->validate(['file' => 'required|file', 'offer_id' => 'required|exists:offers,id']);
        $user = auth()->user();
        try {
            $offer = Offer::findOrFail($request->offer_id);
            $order = Order::where('offer_id', $offer->id)->firstOrFail();
            if ((int)$user->id !== (int)$order->seller_id) return response()->json(['status' => false, 'message' => 'Only seller can upload'], 403);
            if ($request->hasFile('file')) {
                $file        = $request->file('file');
                $originalName = $file->getClientOriginalName();
                $fileName    = time() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $originalName);
                $path        = $file->storeAs('order_deliverables/' . $order->id, $fileName, 'public');
                $attachments = $order->delivery_attachments ?? [];
                $attachments[] = ['name' => $originalName, 'path' => $path, 'type' => $file->getClientMimeType(), 'size' => $file->getSize(), 'url' => asset('/' . $path)];
                $order->delivery_attachments = $attachments;
                $order->save();
                return response()->json(['status' => true, 'message' => 'File uploaded', 'url' => asset('/' . $path), 'data' => $order]);
            }
            return response()->json(['status' => false, 'message' => 'No file provided'], 400);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    protected function notifyBuyer($order, $seller)
    {
        $buyer = Users::find($order->client_id);
        if (!$buyer) return;
        Notification::send($buyer, new OrderDeliveredNotification($order));
    }

    protected function processRefund($order, $amount)
    {
        if ($order->escrow_id) {
            $resp = (new EscrowService())->issueRefund($order->escrow_id, $amount);
            if (!$resp['success']) throw new Exception('Escrow refund failed: ' . ($resp['error'] ?? 'Unknown'));
            return;
        }
        Transaction::create(['user_id' => $order->client_id, 'order_id' => $order->id, 'type' => 'refund', 'amount' => $amount, 'description' => "Refund for order #{$order->id}", 'status' => 'completed']);
        Users::where('id', $order->client_id)->increment('wallet_balance', $amount);
    }

    protected function releaseFundsToSeller($order, $amount)
    {
        if ($order->escrow_id) {
            $resp = (new EscrowService())->releaseFunds($order->escrow_id, $amount);
            if (!$resp['success']) throw new Exception('Escrow release failed: ' . ($resp['error'] ?? 'Unknown'));
            return;
        }
        Transaction::create(['user_id' => $order->seller_id, 'order_id' => $order->id, 'type' => 'payout', 'amount' => $amount, 'description' => "Payout for order #{$order->id}", 'status' => 'completed']);
        Users::where('id', $order->seller_id)->increment('wallet_balance', $amount);
    }

    protected function updateGigRating($gigId)
    {
        if (!$gigId) return;
        $gig = Gig::with('ratings')->find($gigId);
        if ($gig && $gig->ratings->isNotEmpty()) {
            $gig->update(['average_rating' => round($gig->ratings->avg('ratings'), 1), 'rating_count' => $gig->ratings->count()]);
        }
    }

    private function handleError(Exception $e)
    {
        Log::error("Error: " . $e->getMessage());
        return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
    }

    private function validateSubmitOrder(Request $request): array
    {
        return $request->validate([
            'offer_id'         => 'required|exists:offers,id',
            'delivery_message' => 'nullable|string',
            'has_files'        => 'nullable|boolean',
            'chunk'            => 'nullable|file|max:10240',
            'chunk_index'      => 'nullable|integer|min:0',
            'total_chunks'     => 'nullable|integer|min:1',
            'file_name'        => 'nullable|string|max:255',
        ]);
    }

    protected function handleOrderMetadata(Request $request)
    {
        $validated = $request->validate([
            'offer_id'         => 'required|exists:offers,id',
            'delivery_message' => 'nullable|string',
            'has_files'        => 'sometimes|boolean',
        ]);
        $user = auth()->user();
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        $order = Order::where('offer_id', $validated['offer_id'])->first();
        if (!$order) return response()->json(['status' => false, 'message' => 'Order not found'], 404);
        if ($user->id !== $order->seller_id) return response()->json(['status' => false, 'message' => 'Only seller can submit'], 403);
        if (!in_array($order->status, ['Project Started', 'In Revision'])) {
            return response()->json(['status' => false, 'message' => 'Cannot submit in current state'], 400);
        }
        $expectingFiles = $validated['has_files'] ?? false;
        $updateData = ['delivery_message' => $validated['delivery_message'] ?? null];
        if (!$expectingFiles) {
            $updateData['status'] = 'Delivered';
            $updateData['delivered_at'] = now();
            Offer::where('id', $validated['offer_id'])->update(['status' => 'Delivered']);
            $this->notifyBuyer($order, $user);
        }
        $order->update($updateData);
        return response()->json([
            'status'          => true,
            'message'         => $expectingFiles ? 'Metadata saved. Ready for uploads.' : 'Order submitted.',
            'data'            => $order,
            'expecting_files' => $expectingFiles,
        ], 200);
    }

    private function generateJazzCashHtml($amount, $description)
    {
        $txnRefNo       = 'T' . now()->format('YmdHis');
        $txnDateTime    = now()->format('YmdHis');
        $expiryDateTime = now()->addHour()->format('YmdHis');
        $merchantId     = env('JAZZCASH_MERCHANT_ID');
        $password       = env('JAZZCASH_PASSWORD');
        $returnUrl      = env('JAZZCASH_RETURN_URL');
        $salt           = env('JAZZCASH_INTEGRITY_SALT');
        $data = [
            'pp_Version' => '1.1', 'pp_TxnType' => 'MWALLET', 'pp_Language' => 'EN',
            'pp_MerchantID' => $merchantId, 'pp_SubMerchantID' => '', 'pp_Password' => $password,
            'pp_BankID' => 'TBANK', 'pp_ProductID' => 'RETL', 'pp_TxnRefNo' => $txnRefNo,
            'pp_Amount' => intval($amount * 100), 'pp_TxnCurrency' => 'PKR',
            'pp_TxnDateTime' => $txnDateTime, 'pp_BillReference' => 'INV-' . now()->timestamp,
            'pp_Description' => $description, 'pp_TxnExpiryDateTime' => $expiryDateTime,
            'pp_ReturnURL' => $returnUrl, 'ppmpf_1' => '1', 'ppmpf_2' => '2',
            'ppmpf_3' => '3', 'ppmpf_4' => '4', 'ppmpf_5' => '5',
        ];
        ksort($data);
        $concatenated = '';
        foreach ($data as $value) { if (!empty($value)) $concatenated .= '&' . $value; }
        $data['pp_SecureHash'] = hash_hmac('sha256', $salt . $concatenated, $salt);
        return View::make('jazzcash.form', ['data' => $data])->render();
    }

    // ═══════════════════════════════════════════════════════════════
    // 19. DEADLINE EXTENSION SYSTEM (EXPERT -> BD -> CLIENT)
    // ═══════════════════════════════════════════════════════════════

    public function requestDeadlineExtension(Request $request)
    {
        \Log::info('requestDeadlineExtension called', [
            'order_id' => $request->order_id,
            'extra_days' => $request->extra_days,
            'reason' => $request->reason,
            'all' => $request->all()
        ]);

        try {
            $request->validate([
                'order_id' => 'required|exists:orders,id',
                'extra_days' => 'required|integer|min:1|max:30',
                'reason' => 'required|string',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation failed', ['errors' => $e->errors()]);
            throw $e;
        }

        $user = auth()->user();
        $order = Order::find($request->order_id);

        \Log::info('User and Order loaded', [
            'user_id' => $user ? $user->id : null,
            'seller_id' => $order ? $order->seller_id : null,
            'extensions_count' => $order ? $order->deadline_extensions_count : null
        ]);

        if ($user->id !== $order->seller_id) {
            \Log::warning('User is not seller');
            return response()->json(['status' => false, 'message' => 'Only the assigned expert can request a deadline extension.'], 403);
        }

        if ($order->deadline_extensions_count >= 4) {
            \Log::warning('Max extensions reached');
            return response()->json(['status' => false, 'message' => 'Maximum deadline extensions (4) reached.'], 400);
        }

        $pendingRequest = \App\Models\DeadlineExtensionRequest::where('order_id', $order->id)
            ->whereIn('status', ['pending_bd', 'pending_client'])
            ->first();

        if ($pendingRequest) {
            \Log::warning('Pending request exists');
            return response()->json(['status' => false, 'message' => 'A deadline extension request is already pending.'], 400);
        }

        $extension = \App\Models\DeadlineExtensionRequest::create([
            'order_id' => $order->id,
            'expert_id' => $user->id,
            'bd_id' => $order->bd_id,
            'client_id' => $order->client_id,
            'extra_days' => $request->extra_days,
            'reason' => $request->reason,
            'status' => $order->bd_id ? 'pending_bd' : 'pending_client',
        ]);

        \Log::info('Deadline request created', ['id' => $extension->id]);

        $expertName = $user->fname . ' ' . $user->lname;

        // If order has BD, notify BD
        if ($order->bd_id) {
            $bd = Users::find($order->bd_id);
            if ($bd) {
                $bd->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "⏳ Deadline Extension Request: Expert {$expertName} requested {$request->extra_days} extra days for Order #{$order->id}.",
                    'action_url' => "/orders/" . $order->id,
                ]));

                if ($bd->email) {
                    $this->sendEmail(
                        $bd->email,
                        $bd->fname . ' ' . $bd->lname,
                        "⏳ Deadline Extension Request — Order #{$order->id} | GrapeTask",
                        "Deadline Extension Requested ⏳",
                        "<p>Hello <strong>{$bd->fname}</strong>,</p>
                         <p>Expert <strong>{$expertName}</strong> has requested a deadline extension of <strong>{$request->extra_days} days</strong> for Order #{$order->id}.</p>
                         <table width='100%' style='background:#FFFBF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Extra Days:</strong></td><td>{$request->extra_days} days</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Reason:</strong></td><td>{$request->reason}</td></tr>
                         </table>
                         <p>Please review the request and approve or reject it from your dashboard.</p>",
                        'Review Request',
                        url('/orders/' . $order->id),
                        '#FF9800'
                    );
                }
            }
        } else if ($order->client_id) {
            // No BD, notify client directly
            $client = Users::find($order->client_id);
            if ($client) {
                $client->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "⏳ Deadline Extension Request: Expert {$expertName} requested {$request->extra_days} extra days for Order #{$order->id}.",
                    'action_url' => "/orders/" . $order->id,
                ]));

                if ($client->email) {
                    $this->sendEmail(
                        $client->email,
                        $client->fname . ' ' . $client->lname,
                        "⏳ Deadline Extension Request — Order #{$order->id} | GrapeTask",
                        "Deadline Extension Requested ⏳",
                        "<p>Hello <strong>{$client->fname}</strong>,</p>
                         <p>Expert <strong>{$expertName}</strong> has requested a deadline extension of <strong>{$request->extra_days} days</strong> for Order #{$order->id}.</p>
                         <table width='100%' style='background:#FFFBF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$order->id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Extra Days:</strong></td><td>{$request->extra_days} days</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Reason:</strong></td><td>{$request->reason}</td></tr>
                         </table>
                         <p>Please review the request and approve or reject it from your dashboard.</p>",
                        'Review Request',
                        url('/orders/' . $order->id),
                        '#FF9800'
                    );
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Deadline extension requested successfully.',
            'data' => $extension
        ]);
    }

    public function bdApproveDeadlineExtension(Request $request)
    {
        $request->validate([
            'extension_id' => 'required|exists:deadline_extension_requests,id',
            'client_reason' => 'nullable|string'
        ]);

        $user = auth()->user();
        $extension = \App\Models\DeadlineExtensionRequest::find($request->extension_id);

        if ($user->id !== $extension->bd_id && $user->role !== 'admin') {
            return response()->json(['status' => false, 'message' => 'Unauthorized action.'], 403);
        }

        if ($extension->status !== 'pending_bd') {
            return response()->json(['status' => false, 'message' => 'Request is not pending BD approval.'], 400);
        }

        $extension->update([
            'status' => 'pending_client',
            'client_reason' => $request->client_reason ?? $extension->reason
        ]);

        // Notify client
        if ($extension->client_id) {
            $client = Users::find($extension->client_id);
            if ($client) {
                $bdName = $user->fname . ' ' . $user->lname;
                $client->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "⏳ Deadline Extension: BD {$bdName} forwarded a request for {$extension->extra_days} extra days on Order #{$extension->order_id}.",
                    'action_url' => "/orders/" . $extension->order_id,
                ]));

                if ($client->email) {
                    $this->sendEmail(
                        $client->email,
                        $client->fname . ' ' . $client->lname,
                        "⏳ Deadline Extension Request Review — Order #{$extension->order_id} | GrapeTask",
                        "Deadline Extension Forwarded ⏳",
                        "<p>Hello <strong>{$client->fname}</strong>,</p>
                         <p>Business Developer <strong>{$bdName}</strong> has forwarded an extension request of <strong>{$extension->extra_days} days</strong> for Order #{$extension->order_id}.</p>
                         <table width='100%' style='background:#FFFBF0;border-radius:8px;padding:16px;border-left:4px solid #FF9800;margin:16px 0;'>
                           <tr><td style='padding:4px 0;'><strong>Order ID:</strong></td><td>#{$extension->order_id}</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Extra Days:</strong></td><td>{$extension->extra_days} days</td></tr>
                           <tr><td style='padding:4px 0;'><strong>Reason for Client:</strong></td><td>{$extension->client_reason}</td></tr>
                         </table>
                         <p>Please review and approve or reject this request from your dashboard.</p>",
                        'Review Request',
                        url('/orders/' . $extension->order_id),
                        '#FF9800'
                    );
                }
            }
        }

        // Notify expert
        if ($extension->expert_id) {
            $expert = Users::find($extension->expert_id);
            if ($expert) {
                $bdName = $user->fname . ' ' . $user->lname;
                $expert->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "🔄 Update: BD {$bdName} forwarded your extension request to Client for Order #{$extension->order_id}.",
                    'action_url' => "/orders/" . $extension->order_id,
                ]));
            }
        }

        return response()->json(['status' => true, 'message' => 'Request forwarded to Client successfully.']);
    }

    public function bdRejectDeadlineExtension(Request $request)
    {
        $request->validate(['extension_id' => 'required|exists:deadline_extension_requests,id']);
        $user = auth()->user();
        $extension = \App\Models\DeadlineExtensionRequest::find($request->extension_id);

        if ($user->id !== $extension->bd_id && $user->role !== 'admin') {
            return response()->json(['status' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $extension->update(['status' => 'rejected']);

        // Notify expert
        if ($extension->expert_id) {
            $expert = Users::find($extension->expert_id);
            if ($expert) {
                $bdName = $user->fname . ' ' . $user->lname;
                $expert->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "❌ Rejected: BD {$bdName} rejected your deadline extension request for Order #{$extension->order_id}.",
                    'action_url' => "/orders/" . $extension->order_id,
                ]));

                if ($expert->email) {
                    $this->sendEmail(
                        $expert->email,
                        $expert->fname . ' ' . $expert->lname,
                        "❌ Deadline Extension Rejected — Order #{$extension->order_id} | GrapeTask",
                        "Deadline Extension Rejected ❌",
                        "<p>Hello <strong>{$expert->fname}</strong>,</p>
                         <p>We regret to inform you that Business Developer <strong>{$bdName}</strong> has rejected your deadline extension request for Order #{$extension->order_id}.</p>
                         <p>Please deliver the active work as soon as possible to avoid order cancellation.</p>",
                        'View Order Details',
                        url('/orders/' . $extension->order_id),
                        '#EF4444'
                    );
                }
            }
        }

        return response()->json(['status' => true, 'message' => 'Deadline extension request rejected.']);
    }

    public function clientApproveDeadlineExtension(Request $request)
    {
        $request->validate(['extension_id' => 'required|exists:deadline_extension_requests,id']);
        $user = auth()->user();
        $extension = \App\Models\DeadlineExtensionRequest::find($request->extension_id);

        if ($user->id !== $extension->client_id && $user->role !== 'admin') {
            return response()->json(['status' => false, 'message' => 'Unauthorized action.'], 403);
        }

        if ($extension->status !== 'pending_client' && $extension->status !== 'pending_bd') {
            return response()->json(['status' => false, 'message' => 'Request is not pending Client approval.'], 400);
        }

        $order = Order::find($extension->order_id);

        $extension->update(['status' => 'approved']);
        $order->increment('deadline_extensions_count');
        $order->increment('deadline_extended_by_days', $extension->extra_days);

        $clientName = $user->fname . ' ' . $user->lname;

        // Notify expert
        if ($extension->expert_id) {
            $expert = Users::find($extension->expert_id);
            if ($expert) {
                $expert->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "🎉 Approved: Client {$clientName} approved your deadline extension request for Order #{$extension->order_id}.",
                    'action_url' => "/orders/" . $extension->order_id,
                ]));

                if ($expert->email) {
                    $this->sendEmail(
                        $expert->email,
                        $expert->fname . ' ' . $expert->lname,
                        "🎉 Deadline Extension Approved — Order #{$extension->order_id} | GrapeTask",
                        "Deadline Extension Approved 🎉",
                        "<p>Hello <strong>{$expert->fname}</strong>,</p>
                         <p>Great news! Client <strong>{$clientName}</strong> has approved your deadline extension request for Order #{$extension->order_id}.</p>
                         <p>Your deadline has been extended by <strong>{$extension->extra_days} days</strong>.</p>",
                        'View Order Details',
                        url('/orders/' . $extension->order_id),
                        '#10B981'
                    );
                }
            }
        }

        // Notify BD
        if ($extension->bd_id) {
            $bd = Users::find($extension->bd_id);
            if ($bd) {
                $bd->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "✅ Approved: Client {$clientName} approved the deadline extension request for Order #{$extension->order_id}.",
                    'action_url' => "/orders/" . $extension->order_id,
                ]));

                if ($bd->email) {
                    $this->sendEmail(
                        $bd->email,
                        $bd->fname . ' ' . $bd->lname,
                        "🎉 Deadline Extension Approved — Order #{$extension->order_id} | GrapeTask",
                        "Deadline Extension Approved 🎉",
                        "<p>Hello <strong>{$bd->fname}</strong>,</p>
                         <p>Client <strong>{$clientName}</strong> has approved the deadline extension request of <strong>{$extension->extra_days} days</strong> for Order #{$extension->order_id}.</p>
                         <p>The order deadline has been updated successfully.</p>",
                        'View Order Details',
                        url('/orders/' . $extension->order_id),
                        '#10B981'
                    );
                }
            }
        }

        return response()->json(['status' => true, 'message' => 'Deadline extended successfully.']);
    }

    public function clientRejectDeadlineExtension(Request $request)
    {
        $request->validate(['extension_id' => 'required|exists:deadline_extension_requests,id']);
        $user = auth()->user();
        $extension = \App\Models\DeadlineExtensionRequest::find($request->extension_id);

        if ($user->id !== $extension->client_id && $user->role !== 'admin') {
            return response()->json(['status' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $extension->update(['status' => 'rejected']);

        $clientName = $user->fname . ' ' . $user->lname;

        // Notify expert
        if ($extension->expert_id) {
            $expert = Users::find($extension->expert_id);
            if ($expert) {
                $expert->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "❌ Rejected: Client {$clientName} rejected your deadline extension request for Order #{$extension->order_id}.",
                    'action_url' => "/orders/" . $extension->order_id,
                ]));

                if ($expert->email) {
                    $this->sendEmail(
                        $expert->email,
                        $expert->fname . ' ' . $expert->lname,
                        "❌ Deadline Extension Rejected — Order #{$extension->order_id} | GrapeTask",
                        "Deadline Extension Rejected ❌",
                        "<p>Hello <strong>{$expert->fname}</strong>,</p>
                         <p>Client <strong>{$clientName}</strong> has rejected your deadline extension request for Order #{$extension->order_id}.</p>
                         <p>Please deliver the active work as soon as possible to avoid order cancellation.</p>",
                        'View Order Details',
                        url('/orders/' . $extension->order_id),
                        '#EF4444'
                    );
                }
            }
        }

        // Notify BD
        if ($extension->bd_id) {
            $bd = Users::find($extension->bd_id);
            if ($bd) {
                $bd->notify(new MyNotification([
                    'from_name'  => $user->fname,
                    'email_type' => 'deadline_extension',
                    'message'    => "❌ Rejected: Client {$clientName} rejected the deadline extension request for Order #{$extension->order_id}.",
                    'action_url' => "/orders/" . $extension->order_id,
                ]));

                if ($bd->email) {
                    $this->sendEmail(
                        $bd->email,
                        $bd->fname . ' ' . $bd->lname,
                        "❌ Deadline Extension Rejected — Order #{$extension->order_id} | GrapeTask",
                        "Deadline Extension Rejected ❌",
                        "<p>Hello <strong>{$bd->fname}</strong>,</p>
                         <p>Client <strong>{$clientName}</strong> has rejected the deadline extension request for Order #{$extension->order_id}.</p>
                         <p>Please follow up with the expert to ensure timely delivery.</p>",
                        'View Order Details',
                        url('/orders/' . $extension->order_id),
                        '#EF4444'
                    );
                }
            }
        }

        return response()->json(['status' => true, 'message' => 'Deadline extension request rejected.']);
    }
}