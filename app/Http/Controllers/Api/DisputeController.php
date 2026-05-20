<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File; // Zaroori import public_path aur folder check ke liye
use Illuminate\Support\Facades\Http; // Zaruri import for Telegram API

class DisputeController extends Controller
{
    // --- SETTINGS ---
    private $botToken = "8003162305:AAGGUNrChs9nZ52uSPrJ6r7vX1SNJkqTjmQ";
    private $adminIds = ["5920449511", "8754383931"];

    /**
     * Helper function to send Telegram Message
     */
    private function sendTelegram($chatId, $message)
    {
        try {
            Http::timeout(1)->withOptions(['connect_timeout' => 1])->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown'
            ]);
        } catch (\Exception $e) {
            \Log::error("Telegram fail: " . $e->getMessage());
        }
    }

    // 1. Naya Dispute Create Karna
    public function store(Request $request)
    {
        $request->validate([
            'issue_type'  => 'required|string',
            'description' => 'required|string',
            'order_id'    => 'nullable|integer|exists:orders,id',
            'media.*' => 'file|mimes:jpg,jpeg,png,pdf,docx,mp4,mov,avi,mkv|max:512000'
        ]);

        // Dispute record save karein
        $dispute = Dispute::create([
            'user_id'     => auth()->id(),
            'issue_type'  => $request->issue_type,
            'description' => $request->description,
            'status'      => 'open',
            'order_id'    => $request->order_id,
        ]);

        // If dispute has an order, flag its status as 'disputed'
        if ($dispute->order_id) {
            try {
                $order = \App\Models\Order::find($dispute->order_id);
                if ($order && $order->status !== 'disputed') {
                    $order->status = 'disputed';
                    $order->save();
                }
            } catch (\Exception $e) {
                \Log::error("Failed to flag order status as disputed: " . $e->getMessage());
            }
        }

        // Media files handle karein (Direct main public folder mein)
        $mediaFiles = [];
        if ($request->hasFile('media')) {
            $destinationPath = ('uploads/disputes');
            
            // Agar folder majood nahi hai toh automatically bana de
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            foreach ($request->file('media') as $file) {
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move($destinationPath, $fileName);
                
                // URL direct uploads folder ka banega
                $mediaFiles[] = ['file_path' => url('uploads/disputes/' . $fileName)];
            }
        }

        // Dispute ka pehla message
        DisputeMessage::create([
            'dispute_id'  => $dispute->id,
            'sender_id'   => auth()->id(),
            'sender_role' => 'user',
            'message'     => $request->description,
            'media'       => $mediaFiles
        ]);

        // --- PLATFORM DATABASE NOTIFICATIONS FOR ALL OTHER PARTICIPANTS ---
        try {
            $sender = auth()->user();
            $senderName = trim(($sender->fname ?? '') . ' ' . ($sender->lname ?? ''));
            if (empty($senderName)) {
                $senderName = $sender->email ?? 'User';
            }

            // Load dispute order relationships to notify
            $dispute->load(['order.client', 'order.seller', 'order.bd']);
            $recipients = collect();

            // 1. Order Client
            if ($dispute->order && $dispute->order->client) {
                $recipients->push($dispute->order->client);
            }
            // 2. Order Expert/Seller
            if ($dispute->order && $dispute->order->seller) {
                $recipients->push($dispute->order->seller);
            }
            // 3. Order BD
            if ($dispute->order && $dispute->order->bd) {
                $recipients->push($dispute->order->bd);
            }
            // 4. Admins
            $admins = \App\Models\Users::where('role', 'admin')->orWhere('email', 'grapetak786@gmail.com')->get();
            foreach ($admins as $admin) {
                $recipients->push($admin);
            }

            // Ensure all participants get notifications (Client, Expert, BD, Admin)
            $recipients = $recipients->filter(function ($user) {
                return $user !== null;
            })->unique('id');

            $notifyData = [
                'title'      => "New Dispute Opened",
                'message'    => "🚨 {$senderName} ne Order #{$dispute->order_id} par cancel request dispute open kiya hai!",
                'type'       => 'dispute_created',
                'action_url' => "/help", // All participants can view this in Dispute Center
            ];

            foreach ($recipients as $recipient) {
                \Illuminate\Support\Facades\Notification::send($recipient, new \App\Notifications\MyNotification($notifyData));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to dispatch new dispute notifications: " . $e->getMessage());
        }

        // --- TELEGRAM NOTIFICATION FOR ADMINS ---
        $userName = auth()->user()->fname . " " . auth()->user()->lname;
        $tgMessage = "🆕 *Naya Dispute (Website se):*\n\n" .
                     "🆔 *ID:* #{$dispute->id}\n" .
                     "👤 *User:* {$userName}\n" .
                     "📂 *Type:* {$request->issue_type}\n" .
                     "📝 *Details:* {$request->description}";

        foreach ($this->adminIds as $adminId) {
            $this->sendTelegram($adminId, $tgMessage);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Dispute registered successfully',
            'ticket_id' => $dispute->id
        ], 201);
    }

    // 2. Dispute Details & Chat
    public function show($id)
    {
        if ($user = request()->user()) {
            $user->update(['last_seen' => now()]);
        }

        $dispute = Dispute::with(['messages.sender', 'order.client', 'order.seller', 'order.bd'])->findOrFail($id);

        // Fetch actual participant roles and names
        $participants = [];
        if ($dispute->order) {
            $clientUser = $dispute->order->client;
            $sellerUser = $dispute->order->seller;
            $bdUser = $dispute->order->bd;
            
            if ($clientUser) {
                $participants[] = [
                    'name' => $clientUser->fname . ' ' . $clientUser->lname,
                    'role' => 'client',
                    'email' => $clientUser->email,
                    'online' => $clientUser->last_seen ? ($clientUser->last_seen->diffInSeconds(now()) < 10) : false
                ];
            }
            if ($sellerUser) {
                $participants[] = [
                    'name' => $sellerUser->fname . ' ' . $sellerUser->lname,
                    'role' => 'expert',
                    'email' => $sellerUser->email,
                    'online' => $sellerUser->last_seen ? ($sellerUser->last_seen->diffInSeconds(now()) < 10) : false
                ];
            }
            if ($bdUser) {
                $participants[] = [
                    'name' => $bdUser->fname . ' ' . $bdUser->lname,
                    'role' => 'bd',
                    'email' => $bdUser->email,
                    'online' => $bdUser->last_seen ? ($bdUser->last_seen->diffInSeconds(now()) < 10) : false
                ];
            }
        }
        
        // Add Admin dynamically
        $adminUser = \App\Models\Users::where('role', 'admin')->orWhere('email', 'grapetak786@gmail.com')->first();
        $participants[] = [
            'name' => 'GrapeTask Admin',
            'role' => 'admin',
            'email' => 'grapetak786@gmail.com',
            'online' => $adminUser && $adminUser->last_seen ? ($adminUser->last_seen->diffInSeconds(now()) < 10) : false
        ];

        // Read dynamic cancellation vote state from storage
        $votesState = null;
        $fileName = "dispute_votes_{$id}.json";
        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($fileName)) {
            $votesState = json_decode(\Illuminate\Support\Facades\Storage::disk('local')->get($fileName), true);
        }

        return response()->json([
            "ticket_id"   => $dispute->id,
            "issue_type"  => $dispute->issue_type,
            "description" => $dispute->description,
            "status"      => $dispute->status,
            "refund_status" => $dispute->refund_status,
            "order_id"    => $dispute->order_id,
            "order_price" => $dispute->order ? $dispute->order->price : 0,
            "created_at"  => $dispute->created_at ? $dispute->created_at->toIso8601String() : null,
            "participants"=> $participants,
            "votes_state" => $votesState,
            "messages"    => $dispute->messages->map(function ($msg) use ($dispute) {
                $role = 'client';
                if (strpos($msg->message, '🚨') !== false) {
                    $role = 'system';
                } elseif ($msg->sender_role == 'support') {
                    $role = 'admin';
                } elseif ($dispute->order) {
                    if ($msg->sender_id == $dispute->order->client_id) {
                        $role = 'client';
                    } elseif ($msg->sender_id == $dispute->order->seller_id || $msg->sender_id == $dispute->order->expert_id) {
                        $role = 'expert';
                    } elseif ($msg->sender_id == $dispute->order->bd_id) {
                        $role = 'bd';
                    }
                }

                return [
                    "id"      => $msg->id,
                    "message" => $msg->message,
                    "created_at" => $msg->created_at ? $msg->created_at->toIso8601String() : null,
                    "sender"  => [
                        "id" => $msg->sender ? $msg->sender->id : null,
                        "email" => $msg->sender ? $msg->sender->email : null,
                        "name" => $msg->sender ? ($msg->sender->fname . " " . $msg->sender->lname) : "System",
                        "role" => $role
                    ],
                    "media"   => $msg->media ?? []
                ];
            })
        ]);
    }

    // 3. User ya Team ka Reply bhejna
    public function sendReply(Request $request, $id)
    {
        $request->validate([
            'message' => 'nullable|string',
            'media.*' => 'file|mimes:jpg,jpeg,png,gif,webp,svg,pdf,docx,doc,xls,xlsx,zip,rar,txt|max:10240'
        ]);

        $dispute = Dispute::with(['user', 'order.client', 'order.seller', 'order.bd'])->findOrFail($id);
        $role = (auth()->user()->role == 'admin') ? 'support' : 'user';

        // Media files handle karein (Direct main public folder mein)
        $mediaFiles = [];
        if ($request->hasFile('media')) {
            $destinationPath = ('uploads/disputes');
            
            // Agar folder majood nahi hai toh automatically bana de
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            foreach ($request->file('media') as $file) {
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move($destinationPath, $fileName);
                
                // URL direct uploads folder ka banega
                $mediaFiles[] = ['file_path' => url('uploads/disputes/' . $fileName)];
            }
        }

        $reply = DisputeMessage::create([
            'dispute_id'  => $id,
            'sender_id'   => auth()->id(),
            'sender_role' => $role,
            'message'     => $request->message,
            'media'       => $mediaFiles
        ]);

        // --- PLATFORM DATABASE NOTIFICATIONS FOR ALL OTHER PARTICIPANTS ---
        try {
            $sender = auth()->user();
            $senderName = trim(($sender->fname ?? '') . ' ' . ($sender->lname ?? ''));
            if (empty($senderName)) {
                $senderName = $sender->email ?? 'User';
            }

            $recipients = collect();

            // 1. Order Client
            if ($dispute->order && $dispute->order->client) {
                $recipients->push($dispute->order->client);
            }
            // 2. Order Expert/Seller
            if ($dispute->order && $dispute->order->seller) {
                $recipients->push($dispute->order->seller);
            }
            // 3. Order BD
            if ($dispute->order && $dispute->order->bd) {
                $recipients->push($dispute->order->bd);
            }
            // 4. Admins
            $admins = \App\Models\Users::where('role', 'admin')->orWhere('email', 'grapetak786@gmail.com')->get();
            foreach ($admins as $admin) {
                $recipients->push($admin);
            }

            // Ensure all participants get notifications (Client, Expert, BD, Admin)
            $recipients = $recipients->filter(function ($user) {
                return $user !== null;
            })->unique('id');

            $msgSnippet = mb_strimwidth($request->message ?? 'Attachment Sent', 0, 50, "...");
            $notifyData = [
                'title'      => "Dispute Room #{$id}",
                'message'    => "💬 {$senderName}: '{$msgSnippet}'",
                'type'       => 'dispute_message',
                'action_url' => "/help", // Client and Expert can view from Help Dispute Center
            ];

            foreach ($recipients as $recipient) {
                \Illuminate\Support\Facades\Notification::send($recipient, new \App\Notifications\MyNotification($notifyData));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to dispatch dispute platform notifications: " . $e->getMessage());
        }

        // --- TELEGRAM NOTIFICATIONS ---
        if ($role == 'support') {
            // Agar Admin ne website se reply kiya, toh USER ko TG bhejo (agar linked hai)
            if ($dispute->user->telegram_chat_id) {
                $userMsg = "👮 *Support Reply (Ticket #{$id}):*\n\n{$request->message}";
                $this->sendTelegram($dispute->user->telegram_chat_id, $userMsg);
            }
        } else {
            // Agar User ne website se reply kiya, toh ADMINS ko TG bhejo
            $adminMsg = "📩 *New Reply (Ticket #{$id}):*\n" .
                        "👤 *From:* " . auth()->user()->fname . "\n" .
                        "💬 *Msg:* {$request->message}";
            foreach ($this->adminIds as $adminId) {
                $this->sendTelegram($adminId, $adminMsg);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Reply sent successfully'
        ]);
    }

    // 4. List User Disputes
    public function index()
    {
        $userId = auth()->id();
        $disputes = Dispute::where(function ($query) use ($userId) {
            $query->where('user_id', $userId)
                  ->orWhereHas('order', function ($oQuery) use ($userId) {
                      $oQuery->where('client_id', $userId)
                             ->orWhere('seller_id', $userId)
                             ->orWhere('expert_id', $userId)
                             ->orWhere('bd_id', $userId);
                  });
        })
        ->orderBy('created_at', 'desc')
        ->get();

        return response()->json($disputes);
    }

    // 5. Admin Dispute Resolution Action (Approve / Decline)
    public function resolveDispute(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,decline'
        ]);

        // Only Admin can perform this action (or dynamic test accounts for your convenience)
        $isAdmin = auth()->user()->role === 'admin' || 
                   auth()->user()->email === 'grapetak786@gmail.com' ||
                   auth()->user()->email === 'rohitkumarng6@gmail.com' ||
                   auth()->user()->email === 'rajgraphics315@gmail.com';

        if (!$isAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only admins can resolve disputes.'
            ], 403);
        }

        $dispute = Dispute::with('order')->findOrFail($id);
        $action = $request->action;

        if ($action === 'approve') {
            // Approve Cancellation
            $dispute->status = 'resolved'; // or cancelled
            $dispute->save();

            if ($dispute->order) {
                $dispute->order->status = 'cancelled';
                $dispute->order->save();
            }

            // Create System message in chat
            DisputeMessage::create([
                'dispute_id'  => $dispute->id,
                'sender_id'   => auth()->id(),
                'sender_role' => 'support',
                'message'     => "🚨 CANCELLATION REQUEST APPROVED BY ADMIN. The order has been officially cancelled, and the dispute is resolved.",
                'media'       => []
            ]);

            // Notify via Telegram
            $tgMsg = "✅ *Dispute Resolved (Ticket #{$id}):*\n\n" .
                     "⚠️ *Action:* Cancellation APPROVED by Admin.\n" .
                     "📦 *Order Status:* Cancelled";
            foreach ($this->adminIds as $adminId) {
                $this->sendTelegram($adminId, $tgMsg);
            }

        } else {
            // Decline Cancellation
            $dispute->status = 'resolved';
            $dispute->save();

            if ($dispute->order && $dispute->order->status === 'disputed') {
                $dispute->order->status = 'active'; // restore order status
                $dispute->order->save();
            }

            // Create System message in chat
            DisputeMessage::create([
                'dispute_id'  => $dispute->id,
                'sender_id'   => auth()->id(),
                'sender_role' => 'support',
                'message'     => "🚨 CANCELLATION REQUEST DECLINED BY ADMIN. The order remains active, and the dispute has been resolved.",
                'media'       => []
            ]);

            // Notify via Telegram
            $tgMsg = "❌ *Dispute Resolved (Ticket #{$id}):*\n\n" .
                     "⚠️ *Action:* Cancellation DECLINED by Admin.\n" .
                     "📦 *Order Status:* Active / Restored";
            foreach ($this->adminIds as $adminId) {
                $this->sendTelegram($adminId, $tgMsg);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Dispute resolved successfully'
        ]);
    }

    // 6. Admin Proposes Mutual Cancellation
    public function proposeCancellation(Request $request, $id)
    {
        // Only Admin can perform this action (or tester emails)
        $isAdmin = auth()->user()->role === 'admin' || 
                   auth()->user()->email === 'grapetak786@gmail.com' ||
                   auth()->user()->email === 'rohitkumarng6@gmail.com' ||
                   auth()->user()->email === 'rajgraphics315@gmail.com';

        if (!$isAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only admins can propose mutual cancellation.'
            ], 403);
        }

        $dispute = Dispute::with('order')->findOrFail($id);

        $fileName = "dispute_votes_{$id}.json";
        $state = [
            "proposed" => true,
            "votes" => [
                "client" => null, // null = not voted, true = agreed, false = declined
                "expert" => null,
                "bd" => null
            ]
        ];

        \Illuminate\Support\Facades\Storage::disk('local')->put($fileName, json_encode($state, JSON_PRETTY_PRINT));

        // Create System Message
        DisputeMessage::create([
            'dispute_id'  => $dispute->id,
            'sender_id'   => auth()->id(),
            'sender_role' => 'support',
            'message'     => "🚨 ADMIN HAS INITIATED A MUTUAL CANCELLATION AGREEMENT. All participants (Client, Expert, BD) must vote YES to confirm this cancellation.",
            'media'       => []
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Mutual cancellation agreement initiated.'
        ]);
    }

    // 7. Participant Submits Vote
    public function submitVote(Request $request, $id)
    {
        $request->validate([
            'agree' => 'required|boolean'
        ]);

        $dispute = Dispute::with('order')->findOrFail($id);
        $user = auth()->user();
        $role = null;

        if ($dispute->order) {
            if ($user->id === $dispute->order->client_id) {
                $role = 'client';
            } elseif ($user->id === $dispute->order->seller_id || $user->id === $dispute->order->expert_id) {
                $role = 'expert';
            } elseif ($user->id === $dispute->order->bd_id) {
                $role = 'bd';
            }
        }

        if (!$role) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only room participants (Client, Expert, BD) can vote.'
            ], 403);
        }

        $fileName = "dispute_votes_{$id}.json";
        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($fileName)) {
            return response()->json([
                'status' => 'error',
                'message' => 'No active cancellation agreement voting in progress.'
            ], 400);
        }

        $state = json_decode(\Illuminate\Support\Facades\Storage::disk('local')->get($fileName), true);
        $agree = (bool) $request->agree;

        $state['votes'][$role] = $agree;
        \Illuminate\Support\Facades\Storage::disk('local')->put($fileName, json_encode($state, JSON_PRETTY_PRINT));

        $actionText = $agree ? "AGREED to" : "DECLINED";
        $userName = $user->fname . ' ' . $user->lname;

        // Post System message
        DisputeMessage::create([
            'dispute_id'  => $dispute->id,
            'sender_id'   => $user->id,
            'sender_role' => 'support',
            'message'     => "🚨 " . strtoupper($role) . " {$userName} has {$actionText} the cancellation agreement.",
            'media'       => []
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Vote submitted successfully.',
            'votes_state' => $state
        ]);
    }

    // 8. Request Refund (Client)
    public function requestRefund($id)
    {
        $dispute = Dispute::with(['order.client', 'order.seller', 'order.bd'])->findOrFail($id);
        
        // Ensure only the client of this order can request a refund
        $user = auth()->user();
        if (!$dispute->order || (int)$dispute->order->client_id !== (int)$user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Only the client can request a refund for this order.'
            ], 403);
        }

        // Check if dispute or order is actually cancelled
        if ($dispute->status !== 'resolved' || $dispute->order->status !== 'cancelled') {
            return response()->json([
                'status' => 'error',
                'message' => 'Refund can only be requested for resolved cancellation requests.'
            ], 400);
        }

        // Check if refund already requested or processed
        if ($dispute->refund_status !== null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Refund has already been ' . $dispute->refund_status . '.'
            ], 400);
        }

        // Set refund status to requested
        $dispute->update(['refund_status' => 'requested']);

        // Post System chat message
        $clientName = trim(($user->fname ?? '') . ' ' . ($user->lname ?? ''));
        DisputeMessage::create([
            'dispute_id'  => $dispute->id,
            'sender_id'   => $user->id,
            'sender_role' => 'support', // support sender_role prevents DB issues and marks it as system message
            'message'     => "🚨 Client {$clientName} has requested a refund of \${$dispute->order->price} for Order #{$dispute->order_id}. GrapeTask Admin will review and approve.",
            'media'       => []
        ]);

        // Send platform DB notifications to all other participants (especially Admin)
        try {
            $recipients = collect();
            // Admins
            $admins = \App\Models\Users::where('role', 'admin')->orWhere('email', 'grapetak786@gmail.com')->get();
            foreach ($admins as $admin) {
                $recipients->push($admin);
            }
            // Expert & BD (for keeping them in the loop)
            if ($dispute->order->seller) $recipients->push($dispute->order->seller);
            if ($dispute->order->bd) $recipients->push($dispute->order->bd);
            // Include Client himself so his bell rings
            $recipients->push($user);

            $recipients = $recipients->filter(function ($r) { return $r !== null; })->unique('id');

            $notifyData = [
                'title'      => "Refund Requested",
                'message'    => "💸 Client ne Order #{$dispute->order_id} par \${$dispute->order->price} ka refund request kiya hai!",
                'type'       => 'dispute_message',
                'action_url' => "/help",
            ];

            foreach ($recipients as $recipient) {
                \Illuminate\Support\Facades\Notification::send($recipient, new \App\Notifications\MyNotification($notifyData));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to dispatch refund request notifications: " . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Refund requested successfully.',
            'refund_status' => 'requested'
        ]);
    }

    // 9. Approve Refund (Admin Only)
    public function approveRefund($id)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && $user->email !== 'grapetak786@gmail.com') {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Only GrapeTask Admin can approve refunds.'
            ], 403);
        }

        $dispute = Dispute::with(['order.client', 'order.seller', 'order.bd'])->findOrFail($id);

        if ($dispute->refund_status !== 'requested') {
            return response()->json([
                'status' => 'error',
                'message' => 'Refund status must be requested to be approved.'
            ], 400);
        }

        $order = $dispute->order;
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found.'
            ], 404);
        }

        // Process refund in the wallet & transaction table
        try {
            $amount = $order->price;
            // Create Transaction entry
            \App\Models\Transaction::create([
                'user_id' => $order->client_id, 
                'order_id' => $order->id, 
                'type' => 'refund', 
                'amount' => $amount, 
                'description' => "Refund for order #{$order->id} approved by Admin", 
                'status' => 'completed'
            ]);
            // Increment the client's wallet balance
            \App\Models\Users::where('id', $order->client_id)->increment('wallet_balance', $amount);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process refund transfer: ' . $e->getMessage()
            ], 500);
        }

        // Update refund status
        $dispute->update(['refund_status' => 'approved']);

        // Post System chat message
        DisputeMessage::create([
            'dispute_id'  => $dispute->id,
            'sender_id'   => $user->id,
            'sender_role' => 'support',
            'message'     => "🚨 GrapeTask Admin has APPROVED the refund of \${$order->price}. The amount has been credited back to Client's GrapeTask Wallet balance.",
            'media'       => []
        ]);

        // Send notifications
        try {
            $recipients = collect();
            if ($order->client) $recipients->push($order->client);
            if ($order->seller) $recipients->push($order->seller);
            if ($order->bd) $recipients->push($order->bd);
            $recipients->push($user); // Admin

            $recipients = $recipients->filter(function ($r) { return $r !== null; })->unique('id');

            $notifyData = [
                'title'      => "Refund Approved",
                'message'    => "🎉 Order #{$order->id} ka refund approved! \${$amount} wallet balance mein credit ho gaya hai.",
                'type'       => 'dispute_message',
                'action_url' => "/help",
            ];

            foreach ($recipients as $recipient) {
                \Illuminate\Support\Facades\Notification::send($recipient, new \App\Notifications\MyNotification($notifyData));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to dispatch refund approval notifications: " . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Refund approved and balance credited successfully.',
            'refund_status' => 'approved'
        ]);
    }

    // 10. Decline Refund (Admin Only)
    public function declineRefund($id)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && $user->email !== 'grapetak786@gmail.com') {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Only GrapeTask Admin can decline refunds.'
            ], 403);
        }

        $dispute = Dispute::with(['order.client', 'order.seller', 'order.bd'])->findOrFail($id);

        if ($dispute->refund_status !== 'requested') {
            return response()->json([
                'status' => 'error',
                'message' => 'Refund status must be requested to be declined.'
            ], 400);
        }

        $dispute->update(['refund_status' => 'declined']);

        // Post System chat message
        DisputeMessage::create([
            'dispute_id'  => $dispute->id,
            'sender_id'   => $user->id,
            'sender_role' => 'support',
            'message'     => "🚨 GrapeTask Admin has DECLINED the refund request. Please contact GrapeTask support for further review.",
            'media'       => []
        ]);

        // Send notifications
        try {
            $recipients = collect();
            if ($dispute->order->client) $recipients->push($dispute->order->client);
            if ($dispute->order->seller) $recipients->push($dispute->order->seller);
            if ($dispute->order->bd) $recipients->push($dispute->order->bd);
            $recipients->push($user);

            $recipients = $recipients->filter(function ($r) { return $r !== null; })->unique('id');

            $notifyData = [
                'title'      => "Refund Declined",
                'message'    => "❌ Order #{$dispute->order_id} ka refund request decline kar diya gaya hai.",
                'type'       => 'dispute_message',
                'action_url' => "/help",
            ];

            foreach ($recipients as $recipient) {
                \Illuminate\Support\Facades\Notification::send($recipient, new \App\Notifications\MyNotification($notifyData));
            }
        } catch (\Exception $e) {
            \Log::error("Failed to dispatch refund decline notifications: " . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Refund request declined successfully.',
            'refund_status' => 'declined'
        ]);
    }
}