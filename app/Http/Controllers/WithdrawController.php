<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\WithdrawalRequest;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http; // ✅ Added for Telegram API
use Illuminate\Support\Facades\Notification; // ✅ Added for Notifications
use Illuminate\Support\Facades\Storage; // ✅ Added for Screenshot upload
use App\Notifications\MyNotification; // ✅ Make sure this class exists in your app

class WithdrawController extends Controller
{
    /**
     * Submit a withdrawal request
     */
    public function submitRequest(Request $request): JsonResponse
    {
        try {
            // ✅ Validation
            $validator = Validator::make($request->all(), [
                'amount' => [
                    'required',
                    'numeric',
                    'min:10',
                    'max:10000',
                    function ($attribute, $value, $fail) {
                        $user = auth()->user();
                        $availableBalance = $this->getUserBalance($user->id);

                        if ($availableBalance < $value) {
                            $fail('Insufficient balance for withdrawal. Available: $' . number_format($availableBalance, 2));
                        }
                    }
                ],
                'paymentMethod' => 'required|string|in:bank,fast,paypal,crypto',
                'note' => 'nullable|string|max:500',

                // ✅ Only required if payment method is bank
                'bankAccountNumber' => 'required_if:paymentMethod,bank|string|max:100',
                'routingNumber' => 'required_if:paymentMethod,bank|string|max:100',
                'accountHolderName' => 'required_if:paymentMethod,bank|string|max:150',
            ], [
                'amount.required' => 'Withdrawal amount is required.',
                'amount.min' => 'Minimum withdrawal amount is $10.',
                'amount.max' => 'Maximum withdrawal amount is $10,000.',
                'note.max' => 'Note cannot exceed 500 characters.',
                'bankAccountNumber.required_if' => 'Bank account number is required for bank transfers.',
                'routingNumber.required_if' => 'Routing number is required for bank transfers.',
                'accountHolderName.required_if' => 'Account holder name is required for bank transfers.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 422);
            }

            DB::beginTransaction();

            $user = auth()->user();

            // ✅ pull values using the same names as frontend payload
            $amount = $request->amount;
            $note = $request->note ?? '';
            $paymentMethod = $request->paymentMethod;
            $isFast = $request->isFast ?? false;  // true or false

            // ✅ Calculate processing fee (Set to 0 for now)
            $processingFee = 0;
            $netAmount = $amount - $processingFee;

            // ✅ Save withdrawal request
            $withdrawalRequest = WithdrawalRequest::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'note' => $note,
                'processing_fee' => $processingFee,
                'net_amount' => $netAmount,
                'payment_method' => $paymentMethod,
                'bank_account_number' => $request->bankAccountNumber,
                'routing_number' => $request->routingNumber,
                'account_holder_name' => $request->accountHolderName,
            ]);

            // ✅ Deduct user balance
            $this->updateUserBalance($user->id, -$amount);

            DB::commit();

            // ── 1. USER EMAIL & NOTIFICATION (Request Submitted) ─────────
            try {
                Notification::send($user, new MyNotification([
                    'from_name'  => 'GrapeTask Admin',
                    'email_type' => 'withdrawal_submitted',
                    'message'    => "⏳ Your withdrawal request for $" . number_format($amount, 2) . " has been submitted.",
                    'action_url' => "/wallet",
                ]));

                if ($user->email) {
                    $this->sendEmail(
                        $user->email,
                        $user->fname . ' ' . $user->lname,
                        "⏳ Withdrawal Request Received | GrapeTask",
                        "Withdrawal Request Submitted",
                        "<p>Hello <strong>{$user->fname}</strong>,</p>
                         <p>We have successfully received your withdrawal request for <strong>$" . number_format($amount, 2) . "</strong> via <strong>" . ucfirst($paymentMethod) . "</strong>.</p>
                         <p>Your request is currently <strong>Pending</strong>. Our team will review and process it shortly.</p>",
                        'View Wallet',
                        url('/wallet'),
                        '#FF9800'
                    );
                }
            } catch (\Exception $e) { Log::error('User submit withdraw email fail', ['error' => $e->getMessage()]); }
            // ─────────────────────────────────────────────────────────────

            // ── 2. TELEGRAM ADMIN NOTIFICATION ─────────
            try {
                $telegramToken = '8634768691:AAE5ETovrbdVFsUVIUYNraO1KAMELNTlgC4';
                $telegramChatIds = '5920449511,8754383931';
                
                if (!empty($telegramToken) && !empty($telegramChatIds)) {
                    $chatIds = array_unique(explode(',', $telegramChatIds));
                    
                    // User details check
                    $userName = $user->fname ?? 'User';
                    $userEmail = $user->email ?? 'N/A';
                    $userRole = $user->role ?? 'User'; 
                    $currentBalance = $this->getUserBalance($user->id); // Remaining Balance
                    $fastProcessing = $isFast ? 'Yes ⚡' : 'No 🐢';

                    // 💎 Premium Message Format
                    $telegramMessage = "💸 <b>New Withdrawal Request!</b>\n";
                    $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                    $telegramMessage .= "👤 <b>User Info:</b>\n";
                    $telegramMessage .= "🔸 <b>Name:</b> <code>{$userName}</code>\n";
                    $telegramMessage .= "🔸 <b>Role:</b> <code>" . ucfirst($userRole) . "</code>\n";
                    $telegramMessage .= "🔸 <b>Balance Left:</b> 💲<b>" . number_format($currentBalance, 2) . "</b>\n";
                    $telegramMessage .= "━━━━━━━━━━━━━━━━━━━━━━\n";
                    $telegramMessage .= "📤 <b>Request Details:</b>\n";
                    $telegramMessage .= "💰 <b>Amount:</b> 💲<b>" . number_format($amount, 2) . "</b>\n";
                    $telegramMessage .= "🏦 <b>Method:</b> <code>" . ucfirst($paymentMethod) . "</code>\n";
                    $telegramMessage .= "⚡ <b>Fast Processing:</b> {$fastProcessing}\n\n";

                    // Include Bank details if payment method is bank
                    if ($paymentMethod === 'bank') {
                        $telegramMessage .= "🏦 <b>Bank Account Details:</b>\n";
                        $telegramMessage .= "🔸 <b>Holder Name:</b> <code>{$request->accountHolderName}</code>\n";
                        $telegramMessage .= "🔸 <b>Account No:</b> <code>{$request->bankAccountNumber}</code>\n";
                        $telegramMessage .= "🔸 <b>Routing No:</b> <code>{$request->routingNumber}</code>\n\n";
                    }

                    if (!empty($note)) {
                        $telegramMessage .= "📝 <b>Note:</b>\n<i>\"{$note}\"</i>\n\n";
                    }

                    // ✅ Inline Buttons Setup
                    $keyboard = [
                        'inline_keyboard' => [
                            [
                                ['text' => '✅ Approve', 'callback_data' => 'approve_withdraw_' . $withdrawalRequest->id],
                                ['text' => '❌ Reject', 'callback_data' => 'reject_withdraw_' . $withdrawalRequest->id]
                            ],
                            [
                                ['text' => '🖥️ View in Admin Dashboard', 'url' => url('/admin/withdrawals')]
                            ]
                        ]
                    ];

                    // Send Telegram Message
                    foreach ($chatIds as $chatId) {
                        $chatId = trim($chatId);
                        if (!empty($chatId)) {
                            Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                'chat_id' => $chatId, 
                                'text' => $telegramMessage, 
                                'parse_mode' => 'HTML',
                                'reply_markup' => json_encode($keyboard)
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) { 
                Log::error('Telegram notification fail', ['error' => $e->getMessage()]); 
            }
            // ─────────────────────────────────────────────────────────

            Log::info('Withdrawal request submitted', [
                'user_id' => $user->id,
                'amount' => $amount,
                'method' => $paymentMethod,
                'is_fast' => $isFast,
                'request_id' => $withdrawalRequest->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Withdrawal request submitted successfully! We will process it within 24-48 hours.',
                'data' => [
                    'request_id' => $withdrawalRequest->id,
                    'amount' => $amount,
                    'processing_fee' => $processingFee,
                    'net_amount' => $netAmount,
                    'payment_method' => $paymentMethod,
                    'is_fast' => $isFast,
                    'status' => $withdrawalRequest->status,
                    'estimated_processing_time' => $isFast ? 'Within 24 hours' : '2-3 business days'
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Withdrawal request failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing your request. Please try again.'
            ], 500);
        }
    }


    /**
     * Get user's withdrawal history
     */
    public function getHistory(Request $request): JsonResponse
    {
        $user = auth()->user();
        $perPage = (int) $request->get('per_page', 10);

        // Fetch paginated withdrawals
        $withdrawals = WithdrawalRequest::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        // Map items for clean and structured API response
        $items = $withdrawals->map(function ($item) {
            return [
                'id' => $item->id,
                'amount' => (float) $item->amount,
                'processing_fee' => (float) $item->processing_fee,
                'net_amount' => (float) $item->net_amount,
                'status' => $item->status,
                'payment_method' => $item->payment_method,
                'transaction_id' => $item->transaction_id,
                'rejection_reason' => $item->rejection_reason,
                'screenshot_url' => $item->screenshot_url,
                'bank_details' => $item->payment_method === 'bank' ? [
                    'account_name' => $item->account_holder_name,
                    'account_number' => $item->bank_account_number,
                    'routing_number' => $item->routing_number,
                ] : null,
                'created_at' => $item->created_at ? $item->created_at->format('M d, Y h:i A') : null,
                'processed_at' => $item->processed_at ? $item->processed_at->format('M d, Y h:i A') : null,
            ];
        });

        // Fast Single-Query Summary using conditional aggregation
        $summary = WithdrawalRequest::where('user_id', $user->id)
            ->selectRaw('
                SUM(amount) as total_requested,
                SUM(CASE WHEN status = "completed" THEN amount ELSE 0 END) as total_completed,
                SUM(CASE WHEN status = "pending" THEN amount ELSE 0 END) as pending_amount,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_count
            ')->first();

        return response()->json([
            'success' => true,
            'summary' => [
                'total_requested' => (float) ($summary->total_requested ?? 0),
                'total_completed' => (float) ($summary->total_completed ?? 0),
                'pending_amount' => (float) ($summary->pending_amount ?? 0),
                'pending_count' => (int) ($summary->pending_count ?? 0),
            ],
            'pagination' => [
                'total' => $withdrawals->total(),
                'per_page' => $withdrawals->perPage(),
                'current_page' => $withdrawals->currentPage(),
                'last_page' => $withdrawals->lastPage(),
                'next_page_url' => $withdrawals->nextPageUrl(),
                'prev_page_url' => $withdrawals->previousPageUrl(),
            ],
            'data' => $items
        ]);
    }

    /**
     * Cancel a pending withdrawal request
     */
    public function cancelRequest($id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $user = auth()->user();
            $withdrawal = WithdrawalRequest::where('id', $id)
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->first();

            if (!$withdrawal) {
                return response()->json([
                    'success' => false,
                    'message' => 'Withdrawal request not found or cannot be cancelled.'
                ], 404);
            }

            $withdrawal->update(['status' => 'cancelled']);
            $this->updateUserBalance($user->id, $withdrawal->amount);

            DB::commit();

            // ── EMAIL & NOTIFICATION (User Cancelled) ─────────
            try {
                Notification::send($user, new MyNotification([
                    'from_name'  => 'GrapeTask Admin',
                    'email_type' => 'withdrawal_cancelled',
                    'message'    => "❌ You cancelled your withdrawal of $" . number_format($withdrawal->amount, 2) . ".",
                    'action_url' => "/wallet",
                ]));

                if ($user->email) {
                    $this->sendEmail(
                        $user->email,
                        $user->fname . ' ' . $user->lname,
                        "❌ Withdrawal Cancelled | GrapeTask",
                        "Withdrawal Cancelled Successfully",
                        "<p>Hello <strong>{$user->fname}</strong>,</p>
                         <p>You have successfully cancelled your withdrawal request for <strong>$" . number_format($withdrawal->amount, 2) . "</strong>.</p>
                         <p>The amount has been fully refunded and is back in your GrapeTask wallet.</p>",
                        'View Wallet',
                        url('/wallet'),
                        '#F44336'
                    );
                }
            } catch (\Exception $e) { Log::error('User cancel withdraw email fail', ['error' => $e->getMessage()]); }
            // ──────────────────────────────────────────────────

            return response()->json([
                'success' => true,
                'message' => 'Withdrawal request cancelled successfully. Amount has been refunded to your balance.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while cancelling the request.'
            ], 500);
        }
    }

    public function getSummary(): JsonResponse
    {
        $user = auth()->user();

        $grossEarnings = $this->calculateGrossEarnings($user->id);
        $netEarnings = $this->calculateNetEarnings($user->id);
        $referralEarnings = $this->calculateReferralEarnings($user->id);
        $totalSales = $this->calculateTotalSales($user->id);
        $balance = $this->getUserBalance($user->id);
        $pendingWithdrawal = WithdrawalRequest::where('user_id', $user->id)->pending()->sum('amount');

        return response()->json([
            'balance' => $balance,
            'available_balance' => $balance, 
            'gross_earnings' => $grossEarnings,
            'net_earnings' => $netEarnings,
            'referral_earning' => $referralEarnings,
            'total_sales' => $totalSales,
            'pending_withdrawal' => $pendingWithdrawal
        ]);
    }

    public function getMonthlyEarnings(): JsonResponse
    {
        $user = auth()->user();

        $monthlyData = DB::table('orders') 
            ->where('seller_id', $user->id) 
            ->where('status', 'completed')
            ->selectRaw('MONTH(created_at) as month, YEAR(created_at) as year, SUM(seller_amount) as earnings')
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get()
            ->map(function ($item) {
                return [
                    'month' => date('M', mktime(0, 0, 0, $item->month, 1)),
                    'earnings' => (float) $item->earnings
                ];
            });

        return response()->json($monthlyData);
    }

    // ==================== ADMIN METHODS ====================

    public function adminIndex(Request $request): JsonResponse
    {
        $status = $request->get('status', 'pending');
        $perPage = (int) $request->get('per_page', 20);

        $withdrawals = WithdrawalRequest::with('user:id,fname,email,wallet_balance')
            ->when($status !== 'all', function ($query) use ($status) {
                return $query->where('status', $status);
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $items = $withdrawals->map(function ($item) {
            return [
                'id' => $item->id,
                'user' => $item->user,
                'amount' => (float) $item->amount,
                'processing_fee' => (float) $item->processing_fee,
                'net_amount' => (float) $item->net_amount,
                'status' => $item->status,
                'payment_method' => $item->payment_method,
                'transaction_id' => $item->transaction_id,
                'rejection_reason' => $item->rejection_reason,
                'screenshot_url' => $item->screenshot_url,
                'bank_details' => $item->payment_method === 'bank' ? [
                    'account_name' => $item->account_holder_name,
                    'account_number' => $item->bank_account_number,
                    'routing_number' => $item->routing_number,
                ] : null,
                'created_at' => $item->created_at ? $item->created_at->format('M d, Y h:i A') : null,
                'processed_at' => $item->processed_at ? $item->processed_at->format('M d, Y h:i A') : null,
            ];
        });

        return response()->json([
            'success' => true,
            'pagination' => [
                'total' => $withdrawals->total(),
                'per_page' => $withdrawals->perPage(),
                'current_page' => $withdrawals->currentPage(),
                'last_page' => $withdrawals->lastPage(),
                'next_page_url' => $withdrawals->nextPageUrl(),
                'prev_page_url' => $withdrawals->previousPageUrl(),
            ],
            'data' => $items
        ]);
    }

    public function adminApprove($id, Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $withdrawal = WithdrawalRequest::findOrFail($id);

            if ($withdrawal->status !== 'pending') {
                return response()->json(['success' => false, 'message' => 'Only pending withdrawals can be approved.'], 400);
            }

            $withdrawal->update([
                'status' => 'completed',
                'processed_at' => now(),
                'transaction_id' => $request->transaction_id ?? 'TXN_' . time()
            ]);

            DB::commit();

            // ✅ Trigger Success Email
            $this->notifyUserOnStatusChange($withdrawal, 'completed');

            return response()->json(['success' => true, 'message' => 'Withdrawal approved and processed successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'An error occurred while processing the withdrawal.'], 500);
        }
    }

    public function adminReject($id, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            $withdrawal = WithdrawalRequest::findOrFail($id);

            if ($withdrawal->status !== 'pending') {
                return response()->json(['success' => false, 'message' => 'Only pending withdrawals can be rejected.'], 400);
            }

            $withdrawal->update([
                'status' => 'rejected',
                'processed_at' => now(),
                'rejection_reason' => $request->reason
            ]);

            // Refund amount back to user
            $this->updateUserBalance($withdrawal->user_id, $withdrawal->amount);

            DB::commit();

            // ✅ Trigger Reject Email
            $this->notifyUserOnStatusChange($withdrawal, 'rejected', $request->reason);

            return response()->json(['success' => true, 'message' => 'Withdrawal rejected successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'An error occurred while rejecting the withdrawal.'], 500);
        }
    }

    // ==================== HELPER METHODS ====================

    private function getUserBalance($userId)
    {
        return Users::find($userId)->wallet_balance ?? 0;
    }

    private function updateUserBalance($userId, $amount)
    {
        Users::where('id', $userId)->increment('wallet_balance', $amount);
    }

    private function calculateGrossEarnings($userId)
    {
        return DB::table('orders')->where('seller_id', $userId)->where('status', 'completed')->sum('seller_amount') ?? 0;
    }

    private function calculateNetEarnings($userId)
    {
        return DB::table('orders')->where('seller_id', $userId)->where('status', 'completed')->sum('net_seller_amount') ?? 0;
    }

    private function calculateReferralEarnings($userId)
    {
        return 0;
    }

    private function calculateTotalSales($userId)
    {
        return DB::table('orders')->where('seller_id', $userId)->where('status', 'completed')->count();
    }

    // ==================== EMAIL/NOTIFICATION HELPER ====================
    // ✅ Yeh naya function hai jo Approve/Reject hone par user ko email bhejega
    private function notifyUserOnStatusChange($withdrawal, $status, $reason = '')
    {
        try {
            $user = Users::find($withdrawal->user_id);
            if (!$user) return;

            $amountFormatted = number_format($withdrawal->amount, 2);
            
            if ($status === 'completed') {
                $subject = "✅ Withdrawal Approved | GrapeTask";
                $header = "Withdrawal Successful! ✅";
                $body = "<p>Hello <strong>{$user->fname}</strong>,</p>
                         <p>Great news! Your withdrawal request for <strong>\${$amountFormatted}</strong> has been approved and processed.</p>
                         <p>You’ve successfully received your withdrawal of <strong>\${$amountFormatted}</strong> from GrapeTask, Pakistan’s first-ever freelance marketplace.</p>";
                
                // Add receipt link to email body if it exists
                if (!empty($withdrawal->screenshot_url)) {
                    $body .= "<br><p>🧾 <strong>Payment Receipt:</strong> <a href='{$withdrawal->screenshot_url}' target='_blank'>Click here to view your payment receipt</a></p>";
                }

                $color = '#4CAF50';
                $msg = "✅ Your withdrawal of \${$amountFormatted} was approved!";
            } else {
                $subject = "❌ Withdrawal Rejected | GrapeTask";
                $header = "Withdrawal Request Rejected ❌";
                $body = "<p>Hello <strong>{$user->fname}</strong>,</p>
                         <p>Unfortunately, your withdrawal request for <strong>\${$amountFormatted}</strong> has been rejected.</p>
                         <p><strong>Reason for Rejection:</strong> <span style='color:red;'>{$reason}</span></p>
                         <p>The amount has been fully refunded back to your GrapeTask wallet.</p>";
                $color = '#F44336';
                $msg = "❌ Your withdrawal of \${$amountFormatted} was rejected. Reason: {$reason}";
            }

            Notification::send($user, new MyNotification([
                'from_name'  => 'GrapeTask Admin',
                'email_type' => 'withdrawal_' . $status,
                'message'    => $msg,
                'action_url' => "/wallet",
            ]));

            if ($user->email) {
                $this->sendEmail(
                    $user->email,
                    $user->fname . ' ' . $user->lname,
                    $subject,
                    $header,
                    $body,
                    'View Wallet',
                    url('/wallet'),
                    $color
                );
            }
        } catch (\Exception $e) {
            Log::error('Withdrawal status notification failed: ' . $e->getMessage());
        }
    }


    // ==================== TELEGRAM WEBHOOK METHOD ====================
    
    public function handleTelegramWebhook(Request $request)
    {
        $data = $request->all();
        $telegramToken = '8634768691:AAE5ETovrbdVFsUVIUYNraO1KAMELNTlgC4';

        // Check if it's a message reply (either photo for approval or text for rejection)
        if (isset($data['message']) && isset($data['message']['reply_to_message'])) {
            $message = $data['message'];
            $replyToText = $message['reply_to_message']['text'] ?? '';

            // 1. Check for Screenshot upload (Approval)
            if (preg_match('/screenshot for Withdrawal ID:\s*(\d+)/', $replyToText, $matches)) {
                if (isset($message['photo'])) {
                    $withdrawId = $matches[1];
                    $withdrawal = WithdrawalRequest::find($withdrawId);

                    if ($withdrawal && $withdrawal->status === 'pending') {
                        try {
                            $photoInfo = end($message['photo']); // Get highest resolution photo
                            $fileId = $photoInfo['file_id'];

                            // Get file path from Telegram
                            $response = Http::get("https://api.telegram.org/bot{$telegramToken}/getFile", [
                                'file_id' => $fileId
                            ]);

                            if ($response->successful()) {
                                $filePath = $response->json()['result']['file_path'];
                                $fileUrl = "https://api.telegram.org/file/bot{$telegramToken}/{$filePath}";

                                // Download image
                                $imageContents = file_get_contents($fileUrl);
                                $filename = 'screenshot_' . $withdrawId . '_' . time() . '.jpg';
                                
                                // Save to base_path('uploads/recipts-withdrawal')
                                $saveDir = base_path('uploads/recipts-withdrawal');
                                if (!file_exists($saveDir)) {
                                    mkdir($saveDir, 0777, true);
                                }
                                file_put_contents($saveDir . '/' . $filename, $imageContents);
                                
                                $fullScreenshotUrl = url('uploads/recipts-withdrawal/' . $filename);

                                DB::beginTransaction();
                                
                                // Directly setting properties and calling save() bypasses $fillable requirement
                                $withdrawal->status = 'completed';
                                $withdrawal->processed_at = now();
                                $withdrawal->transaction_id = 'TG_APP_' . time();
                                $withdrawal->screenshot_url = $fullScreenshotUrl;
                                $withdrawal->save();

                                DB::commit();

                                // Send Success Email
                                $this->notifyUserOnStatusChange($withdrawal, 'completed');

                                // Notify ALL Admins on Telegram
                                $adminChatId = $message['chat']['id'];
                                $adminName = $message['from']['first_name'] ?? 'Admin';
                                $telegramChatIds = '5920449511,8754383931';
                                $chatIds = array_unique(explode(',', $telegramChatIds));

                                foreach ($chatIds as $cId) {
                                    $cId = trim($cId);
                                    if (!empty($cId)) {
                                        $msgText = ($cId == $adminChatId) 
                                            ? "✅ Screenshot saved! You approved Withdrawal ID {$withdrawId} successfully.\n\n🔗 Screenshot URL: {$fullScreenshotUrl}" 
                                            : "✅ Withdrawal ID {$withdrawId} was APPROVED by {$adminName} (ID: {$adminChatId}).\n\n🔗 Screenshot URL: {$fullScreenshotUrl}";
                                        
                                        Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                            'chat_id' => $cId,
                                            'text' => $msgText
                                        ]);
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            DB::rollBack();
                            Log::error('Screenshot save error', ['error' => $e->getMessage()]);
                            Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                'chat_id' => $message['chat']['id'],
                                'text' => "❌ Failed to save screenshot. Please try again.",
                                'reply_to_message_id' => $message['message_id']
                            ]);
                        }
                    } else {
                        Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id' => $message['chat']['id'],
                            'text' => "⚠️ This withdrawal is already processed or doesn't exist.",
                            'reply_to_message_id' => $message['message_id']
                        ]);
                    }
                } else {
                    Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                        'chat_id' => $message['chat']['id'],
                        'text' => "⚠️ Please reply with a PHOTO (screenshot), not text.",
                        'reply_to_message_id' => $message['message_id']
                    ]);
                }
                return response()->json(['status' => 'ok']);
            }

            // 2. Check for Reason (Rejection)
            if (preg_match('/rejecting Withdrawal ID:\s*(\d+)/', $replyToText, $matches)) {
                if (isset($message['text'])) {
                    $withdrawId = $matches[1];
                    $reason = $message['text'];
                    $withdrawal = WithdrawalRequest::find($withdrawId);

                    if ($withdrawal && $withdrawal->status === 'pending') {
                        DB::beginTransaction();
                        try {
                            $withdrawal->update([
                                'status' => 'rejected',
                                'processed_at' => now(),
                                'rejection_reason' => $reason
                            ]);
                            
                            // Refund Balance
                            $this->updateUserBalance($withdrawal->user_id, $withdrawal->amount);
                            
                            DB::commit();

                            // Send Reject Email
                            $this->notifyUserOnStatusChange($withdrawal, 'rejected', $reason);

                            // Notify ALL Admins on Telegram
                            $adminChatId = $message['chat']['id'];
                            $adminName = $message['from']['first_name'] ?? 'Admin';
                            $telegramChatIds = '5920449511,8754383931';
                            $chatIds = array_unique(explode(',', $telegramChatIds));

                            foreach ($chatIds as $cId) {
                                $cId = trim($cId);
                                if (!empty($cId)) {
                                    $msgText = ($cId == $adminChatId) 
                                        ? "✅ You have successfully rejected Withdrawal ID {$withdrawId}.\n📝 Reason: {$reason}" 
                                        : "❌ Withdrawal ID {$withdrawId} was REJECTED by {$adminName} (ID: {$adminChatId}).\n📝 Reason: {$reason}";
                                    
                                    Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                        'chat_id' => $cId,
                                        'text' => $msgText
                                    ]);
                                }
                            }
                        } catch (\Exception $e) {
                            DB::rollBack();
                            Log::error('Telegram rejection error', ['error' => $e->getMessage()]);
                            Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                                'chat_id' => $message['chat']['id'],
                                'text' => "❌ Failed to process rejection. Please try again.",
                                'reply_to_message_id' => $message['message_id']
                            ]);
                        }
                    } else {
                        Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id' => $message['chat']['id'],
                            'text' => "⚠️ This withdrawal is already processed or doesn't exist.",
                            'reply_to_message_id' => $message['message_id']
                        ]);
                    }
                } else {
                    Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                        'chat_id' => $message['chat']['id'],
                        'text' => "⚠️ Please reply with TEXT stating the reason for rejection.",
                        'reply_to_message_id' => $message['message_id']
                    ]);
                }
                return response()->json(['status' => 'ok']);
            }
        }

        // Check if message is from a button click
        if (isset($data['callback_query'])) {
            $callbackQuery = $data['callback_query'];
            $callbackData = $callbackQuery['data']; // e.g. approve_withdraw_5
            $chatId = $callbackQuery['message']['chat']['id'];
            $messageId = $callbackQuery['message']['message_id'];
            $callbackQueryId = $callbackQuery['id'];
            $originalText = $callbackQuery['message']['text'] ?? '';

            $alertText = "Processing...";
            $appendStatus = "";

            try {
                DB::beginTransaction();

                if (str_starts_with($callbackData, 'approve_withdraw_')) {
                    $withdrawId = str_replace('approve_withdraw_', '', $callbackData);
                    $withdrawal = WithdrawalRequest::find($withdrawId);

                    if ($withdrawal && $withdrawal->status === 'pending') {
                        // Ask for screenshot instead of instant approval
                        Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id' => $chatId,
                            'text' => "📸 Please upload a screenshot for Withdrawal ID: {$withdrawId}\n\n(Reply to this message with the screenshot photo)",
                            'reply_markup' => json_encode([
                                'force_reply' => true
                            ])
                        ]);

                        $alertText = "Please reply with a screenshot to approve.";
                        $appendStatus = "\n\n🟡 <b>STATUS: WAITING FOR SCREENSHOT</b> 📸";
                        DB::commit();

                    } else {
                        $alertText = "⚠️ This request is already processed or doesn't exist.";
                        DB::rollBack();
                    }

                } elseif (str_starts_with($callbackData, 'reject_withdraw_')) {
                    $withdrawId = str_replace('reject_withdraw_', '', $callbackData);
                    $withdrawal = WithdrawalRequest::find($withdrawId);

                    if ($withdrawal && $withdrawal->status === 'pending') {
                        // Ask for reason instead of instant rejection
                        Http::post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id' => $chatId,
                            'text' => "🚫 Please provide a reason for rejecting Withdrawal ID: {$withdrawId}\n\n(Reply to this message with the reason)",
                            'reply_markup' => json_encode([
                                'force_reply' => true
                            ])
                        ]);
                        
                        $alertText = "Please reply with a reason to reject.";
                        $appendStatus = "\n\n🟡 <b>STATUS: WAITING FOR REASON</b> 🚫";
                        DB::commit();

                    } else {
                        $alertText = "⚠️ This request is already processed or doesn't exist.";
                        DB::rollBack();
                    }
                }

                // 1. Show Pop-up Alert on Telegram App
                Http::post("https://api.telegram.org/bot{$telegramToken}/answerCallbackQuery", [
                    'callback_query_id' => $callbackQueryId,
                    'text' => $alertText,
                    'show_alert' => true
                ]);

                // 2. Remove buttons from message and add "Status" text below it
                if ($appendStatus !== "") {
                    Http::post("https://api.telegram.org/bot{$telegramToken}/editMessageText", [
                        'chat_id' => $chatId,
                        'message_id' => $messageId,
                        'text' => $originalText . $appendStatus,
                        'parse_mode' => 'HTML'
                    ]);
                }

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Telegram webhook error', ['error' => $e->getMessage()]);
            }
        }

        return response()->json(['status' => 'ok']);
    }
}