<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Users;
use App\Events\MessageSent;
use App\Events\MessageRead;
use App\Events\UserTyping;
use App\Events\UserOnline;
use App\Events\UserOffline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use App\Models\UserNotification;

class MessageController extends Controller
{
    public function send(Request $request)
    {
        $request->validate([
            'receiver_id'     => 'required_without:conversation_id|nullable|exists:users,id',
            'conversation_id' => 'required_without:receiver_id|nullable|exists:conversations,id',
            'offer_id'        => 'nullable|exists:offers,id',
            'message'         => 'required_without:file|nullable|string|max:1000',
            'file'            => 'required_without:message|nullable|file',
            'message_type'    => 'nullable|in:text,file,offer,offer_declined,call'
        ]);

        $currentUser = Auth::user();
        $conversationId = $request->conversation_id;
        $receiverId = $request->receiver_id;

        // Security filter for phone numbers & off-platform communication keywords
        $violation = $this->containsContactDetails($request->message);
        if ($request->message && $violation) {
            return response()->json([
                'status' => 'error',
                'security_block' => true,
                'message' => "Security Block: You are trying to share {$violation} details. This is NOT allowed on GrapeTask. Continuing to share contact details will result in your account being banned."
            ], 403);
        }

        if ($conversationId) {
            $conversation = Conversation::with(['participants', 'order'])->findOrFail($conversationId);
            if (!$conversation->participants->contains($currentUser)) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        } else {
            $conversation = Conversation::with(['participants', 'order'])->whereHas('participants', function ($query) use ($currentUser) {
                $query->where('user_id', $currentUser->id);
            })->whereHas('participants', function ($query) use ($receiverId) {
                $query->where('user_id', $receiverId);
            })->first();

            if (!$conversation) {
                $conversation = Conversation::create();
                $conversation->participants()->attach([$currentUser->id, $receiverId]);
                $conversation->load(['participants', 'order']);
            }
        }

        // Block message sending to group chats associated with completed orders
        if ($conversation->is_group && $conversation->order_id) {
            $order = $conversation->order ?: \App\Models\Order::find($conversation->order_id);
            if ($order && strtolower($order->status) === 'completed') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'This group conversation is read-only because the linked order has been completed.'
                ], 403);
            }
        }

        $message = new Message();
        $message->conversation_id = $conversation->id;
        $message->sender_id = $currentUser->id;
        $message->receiver_id = $conversation->is_group ? null : ($receiverId ?: $conversation->participants->where('id', '!=', $currentUser->id)->first()?->id);
        $message->offer_id = $request->offer_id ?? null;
        $message->message = $request->message;
        $message->message_type = $request->hasFile('file') ? 'file' : ($request->message_type ?? 'text');
        $message->read = false;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('messages', $fileName, 'public');
            $message->file_path = $path;
            $message->file_name = $file->getClientOriginalName();
            $message->file_size = $file->getSize();
        }

        $message->save();
        $conversation->touch();

        // 👇👇👇 YAHAN SE NOTIFICATION KA CODE ADD KAREIN 👇👇👇
        try {
            $senderName = $currentUser->fname ?? $currentUser->name ?? 'User';
            $isVoice = false;
            if ($request->hasFile('file')) {
                $origName = $request->file('file')->getClientOriginalName();
                if (stripos($origName, 'voice_note') !== false || preg_match('/\.(mp3|wav|ogg|webm|m4a|3gp|aac)$/i', $origName)) {
                    $isVoice = true;
                }
            }

            $notificationMsgText = $request->hasFile('file') 
                ? ($isVoice ? "🎙️ Ek voice message bheja hai." : "📁 Ek nayi file bheji hai.")
                : \Illuminate\Support\Str::limit($request->message, 50);

            if ($conversation->is_group) {
                $recipients = $conversation->participants->filter(function($p) use ($currentUser) {
                    return $p->id !== $currentUser->id;
                });
            } else {
                $recipients = collect([]);
                $rId = $message->receiver_id ?: $receiverId;
                if ($rId) {
                    $receiverUser = Users::find($rId);
                    if ($receiverUser) {
                        $recipients->push($receiverUser);
                    }
                }
            }

            foreach ($recipients as $recipient) {
                \Illuminate\Support\Facades\Notification::send($recipient, new \App\Notifications\MyNotification([
                    'from_name'  => $senderName,
                    'email_type' => 'new_message',
                    'message'    => $conversation->is_group 
                        ? "💬 Naya Group Message! {$senderName} ne '{$conversation->title}' mein kaha: '{$notificationMsgText}'"
                        : "💬 Naya Message! {$senderName} ne aapse kaha: '{$notificationMsgText}'",
                    'action_url' => "/messages/" . $conversation->id
                ]));
                Log::info('Notification sent to Recipient for new message', ['recipient_id' => $recipient->id, 'conversation_id' => $conversation->id]);
            }
        } catch (\Exception $e) {
            Log::error('Message notification failed', ['error' => $e->getMessage()]);
        }
        // 👆👆👆 NOTIFICATION KA CODE YAHAN KHATAM HOTA HAI 👆👆👆

        // Handle broadcasting with proper error handling
        $broadcastSuccess = $this->handleBroadcast($message);

        return response()->json([
            'status' => 'success',
            'message' => 'Message sent successfully',
            'broadcast_status' => $broadcastSuccess ? 'success' : 'failed',
            'data' => [
                'message' => $message,
                'conversation_id' => $conversation->id,
            ],
        ], 201);
    }

    /**
     * Handle typing indicator
     */
    public function typing(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'is_typing' => 'required|boolean'
        ]);

        $currentUser = Auth::user();
        $receiverId = $request->receiver_id;

        // Find conversation
        $conversation = Conversation::whereHas('participants', function ($query) use ($currentUser) {
            $query->where('user_id', $currentUser->id);
        })->whereHas('participants', function ($query) use ($receiverId) {
            $query->where('user_id', $receiverId);
        })->first();

        if ($conversation) {
            try {
                broadcast(new UserTyping(
                    $conversation->id,
                    $currentUser->id,
                    $currentUser->fname,
                    $request->is_typing
                ))->toOthers();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Typing indicator sent'
                ]);
            } catch (\Exception $e) {
                Log::error('❌ Typing indicator broadcast failed', ['error' => $e->getMessage()]);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to send typing indicator'
                ], 500);
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Conversation not found'
        ], 404);
    }

    /**
     * Mark messages as read
     */
    public function markAsRead(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'message_ids' => 'required|array',
            'message_ids.*' => 'exists:messages,id'
        ]);

        $currentUser = Auth::user();
        $conversationId = $request->conversation_id;
        $messageIds = $request->message_ids;

        // Update messages as read
        $conversation = \App\Models\Conversation::find($conversationId);
        $query = Message::whereIn('id', $messageIds)
            ->where('conversation_id', $conversationId)
            ->where('read', false);

        if ($conversation && !$conversation->is_group) {
            $query->where('receiver_id', $currentUser->id);
        } else {
            $isParticipant = $conversation ? $conversation->participants()->where('user_id', $currentUser->id)->exists() : false;
            if (!$isParticipant) {
                return response()->json(['status' => false, 'message' => 'Unauthorized action.'], 403);
            }
            $query->where('sender_id', '!=', $currentUser->id);
        }

        $messagesToUpdate = $query->get();
        $updated = 0;

        foreach ($messagesToUpdate as $message) {
            $readBy = is_array($message->read_by) ? $message->read_by : [];
            $alreadyRead = false;
            foreach ($readBy as $viewer) {
                if (isset($viewer['id']) && $viewer['id'] == $currentUser->id) {
                    $alreadyRead = true;
                    break;
                }
            }
            if (!$alreadyRead) {
                $readBy[] = [
                    'id' => $currentUser->id,
                    'name' => trim($currentUser->fname . ' ' . $currentUser->lname) ?: $currentUser->name,
                    'role' => $currentUser->role,
                    'time' => now()->toIso8601String()
                ];
                $message->read_by = $readBy;
            }
            $message->read = true;
            $message->read_at = now();
            $message->save();
            $updated++;
        }

        if ($updated > 0) {
            try {
                broadcast(new MessageRead(
                    $conversationId,
                    $messageIds,
                    $currentUser->id,
                    $currentUser->fname
                ))->toOthers();

                return response()->json([
                    'status' => 'success',
                    'message' => "{$updated} messages marked as read",
                    'updated_count' => $updated
                ]);
            } catch (\Exception $e) {
                Log::error('❌ Message read broadcast failed', ['error' => $e->getMessage()]);
                return response()->json([
                    'status' => 'success',
                    'message' => "{$updated} messages marked as read (broadcast failed)",
                    'updated_count' => $updated
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'No messages to mark as read',
            'updated_count' => 0
        ]);
    }

    /**
     * Set user online status
     */
    public function setOnline()
    {
        $currentUser = Auth::user();

        try {
            // Update user's last seen
            $currentUser->update(['last_seen' => now()]);

            broadcast(new UserOnline(
                $currentUser->id,
                $currentUser->fname,
                now()
            ));

            return response()->json([
                'status' => 'success',
                'message' => 'User status set to online'
            ]);
        } catch (\Exception $e) {
            Log::error('❌ User online broadcast failed', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to set online status'
            ], 500);
        }
    }

    /**
     * Set user offline status
     */
    public function setOffline()
    {
        $currentUser = Auth::user();

        try {
            // Update user's last seen
            $currentUser->update(['last_seen' => now()]);

            broadcast(new UserOffline(
                $currentUser->id,
                $currentUser->fname,
                now()
            ));

            return response()->json([
                'status' => 'success',
                'message' => 'User status set to offline'
            ]);
        } catch (\Exception $e) {
            Log::error('❌ User offline broadcast failed', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to set offline status'
            ], 500);
        }
    }

    /**
     * Get conversation participants' online status
     */
    public function getOnlineStatus(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:conversations,id'
        ]);

        $conversation = Conversation::with(['participants' => function($query) {
            $query->select('users.id', 'users.fname', 'users.last_seen');
        }])->find($request->conversation_id);

        $participants = $conversation->participants->map(function($user) {
            return [
                'id' => $user->id,
                'name' => $user->fname,
                'last_seen' => $user->last_seen,
                'is_online' => $user->last_seen && $user->last_seen->diffInMinutes(now()) < 5
            ];
        });

        return response()->json([
            'status' => 'success',
            'participants' => $participants
        ]);
    }

    public function fetch(Request $request)
    {
        $currentUser = Auth::user();
        $conversationId = $request->conversation_id;
        $receiverId = $request->receiver_id;

        if ($conversationId) {
            $conversation = Conversation::with('participants')->findOrFail($conversationId);
            if (!$conversation->participants->contains($currentUser)) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            
            $messages = Message::where('conversation_id', $conversationId)
                ->with(['offer.order', 'sender:id,fname,image'])
                ->orderBy('created_at', 'asc')
                ->get();
        } else {
            if (!$receiverId) {
                $admin = Users::where('role', 'admin')->first();
                if (!$admin) {
                    return response()->json(['error' => 'Admin not found.'], 404);
                }
                $receiverId = $admin->id;
            }

            $conversation = Conversation::whereHas('participants', function ($query) use ($currentUser) {
                $query->where('user_id', $currentUser->id);
            })->whereHas('participants', function ($query) use ($receiverId) {
                $query->where('user_id', $receiverId);
            })->first();

            if ($conversation) {
                $messages = Message::where('conversation_id', $conversation->id)
                    ->with(['offer.order', 'sender:id,fname,image'])
                    ->orderBy('created_at', 'asc')
                    ->get();
            } else {
                $messages = collect([]);
            }
        }

        // Filter messages deleted for me
        $messages = $messages->filter(function ($msg) use ($currentUser) {
            $deletedBy = is_array($msg->deleted_by) ? $msg->deleted_by : [];
            return !in_array($currentUser->id, $deletedBy);
        })->values();

        return response()->json([
            'status' => 'success',
            'messages' => $messages,
        ]);
    }

    /**
     * Handle message broadcasting with error handling
     */
    private function handleBroadcast(Message $message)
    {
        try {
            \Log::info('📢 Broadcasting MessageSent', [
                'conversation_id' => $message->conversation_id,
                'sender_id' => $message->sender_id,
                'receiver_id' => $message->receiver_id,
                'channel' => 'conversation.' . $message->conversation_id
            ]);

            broadcast(new MessageSent($message))->toOthers();

            return true;
        } catch (\Exception $e) {
            \Log::error('❌ Broadcast failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    // ... (keep your existing download methods as they are)
    public function download(Request $request, $path)
    {
        try {
            \Log::info('[Download] Request received', [
                'file' => $path,
                'user_id' => auth()->id(),
                'ip' => $request->ip(),
                'headers' => $request->headers->all(),
            ]);

            $filePath = 'public/' . $path;

            if (!Storage::exists($filePath)) {
                \Log::warning('[Download] File not found', [
                    'path' => $filePath
                ]);
                return response()->json(['message' => 'File not found'], 404);
            }

            $fullPath = Storage::path($filePath);
            $mimeType = Storage::mimeType($filePath);
            $fileSize = Storage::size($filePath);
            $fileName = basename($filePath);

            \Log::info('[Download] File ready for download', [
                'path' => $fullPath,
                'mime' => $mimeType,
                'size_bytes' => $fileSize,
                'download_name' => $fileName
            ]);

            return response()->download($fullPath, $fileName, [
                'Content-Type' => $mimeType,
                'Content-Length' => $fileSize,
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET',
                'Access-Control-Allow-Headers' => 'Authorization, Content-Type',
                'Cache-Control' => 'no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);

        } catch (\Exception $e) {
            \Log::error('[Download] Exception caught', [
                'file' => $path,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Download failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadWithToken(Request $request, $path)
    {
        try {
            \Log::info('[DownloadWithToken] Request received', [
                'file' => $path,
                'ip' => $request->ip(),
                'headers' => $request->headers->all(),
                'query_params' => $request->query()
            ]);

            $token = $request->get('token') ?: $request->bearerToken();

            if (!$token) {
                \Log::warning('[DownloadWithToken] No token provided');
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
            $user = $accessToken ? $accessToken->tokenable : null;

            if (!$user) {
                \Log::warning('[DownloadWithToken] Invalid or expired token', [
                    'token' => $token
                ]);
                return response()->json(['error' => 'Invalid token'], 401);
            }

            \Log::info('[DownloadWithToken] Token validated', [
                'user_id' => $user->id
            ]);

            $filePath = 'public/' . $path;

            if (!Storage::exists($filePath)) {
                \Log::warning('[DownloadWithToken] File not found', [
                    'path' => $filePath
                ]);
                return response()->json(['message' => 'File not found'], 404);
            }

            $fullPath = Storage::path($filePath);
            $mimeType = Storage::mimeType($filePath);
            $fileSize = Storage::size($filePath);
            $fileName = basename($filePath);

            \Log::info('[DownloadWithToken] File ready for download', [
                'path' => $fullPath,
                'mime' => $mimeType,
                'size_bytes' => $fileSize,
                'download_name' => $fileName
            ]);

            return response()->download($fullPath, $fileName, [
                'Content-Type' => $mimeType,
                'Content-Length' => $fileSize,
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET',
                'Access-Control-Allow-Headers' => 'Authorization, Content-Type',
                'Cache-Control' => 'no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);

        } catch (\Exception $e) {
            \Log::error('[DownloadWithToken] Exception caught', [
                'file' => $path,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Download failed: ' . $e->getMessage()], 500);
        }
    }

    public function serveFileWithToken(Request $request, $path)
    {
        try {
            $token = $request->get('token') ?: $request->bearerToken();

            if (!$token) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
            $user = $accessToken ? $accessToken->tokenable : null;

            if (!$user) {
                return response()->json(['error' => 'Invalid token'], 401);
            }

            $filePath = 'public/' . $path;

            if (!Storage::exists($filePath)) {
                return response()->json(['message' => 'File not found'], 404);
            }

            $fullPath = Storage::path($filePath);
            $mimeType = Storage::mimeType($filePath);

            return response()->file($fullPath, [
                'Content-Type' => $mimeType,
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET',
                'Access-Control-Allow-Headers' => 'Authorization, Content-Type',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to serve file: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test Pusher connection
     */
    public function testPusher()
    {
        try {
            if (config('broadcasting.default') !== 'pusher') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pusher is not the default broadcast driver'
                ]);
            }

            $pusher = new \Pusher\Pusher(
                config('broadcasting.connections.pusher.key'),
                config('broadcasting.connections.pusher.secret'),
                config('broadcasting.connections.pusher.app_id'),
                config('broadcasting.connections.pusher.options')
            );

            $result = $pusher->trigger('test-channel', 'test-event', [
                'message' => 'Test message',
                'timestamp' => now()
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Pusher connection successful',
                'result' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pusher connection failed: ' . $e->getMessage(),
                'error_details' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ]);
        }
    }

    /**
     * Security filter: Detect contact details and off-platform request keywords
     */
    private function containsContactDetails($text) {
        if (empty($text)) return false;
        
        $normalizedText = strtolower($text);
        
        $platforms = [
            "WhatsApp" => ['whatsapp', 'watsap', 'whtsapp', 'whats app', 'wa.me'],
            "Telegram" => ['telegram', 'tg.me'],
            "Skype" => ['skype'],
            "Imo" => ['imo'],
            "Viber" => ['viber'],
            "WeChat" => ['wechat'],
            "Facebook" => ['facebook', 'fb'],
            "YouTube" => ['youtube', 'youtu.be'],
            "Discord" => ['discord'],
            "Instagram" => ['instagram', 'insta'],
            "Snapchat" => ['snapchat', 'snap'],
            "Direct Contact / Phone keywords" => ['phone number', 'mobile number', 'contact number', 'phone no', 'mobile no', 'number do', 'number de', 'contact karo', 'whatsapp pr', 'whatsapp par', 'whatsapp pe', 'call me', 'contact me on', 'baat karein', 'direct client']
        ];

        foreach ($platforms as $name => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($normalizedText, $keyword) !== false) {
                    return $name;
                }
            }
        }

        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $normalizedText)) {
            return "Email Address";
        }

        if (preg_match('/@([a-zA-Z0-9._]{2,})/', $normalizedText)) {
            return "Social Media Username / Handle";
        }
        
        $wordsMap = [
            'zero' => '0', 'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4',
            'five' => '5', 'six' => '6', 'seven' => '7', 'eight' => '8', 'nine' => '9',
            'o' => '0'
        ];
        $textWithDigits = str_replace(array_keys($wordsMap), array_values($wordsMap), $normalizedText);

        $cleanText = preg_replace('/\b\d{4}[-\/]\d{2}[-\/]\d{2}\b/', '', $textWithDigits);
        $cleanText = preg_replace('/\b\d{2}[-\/]\d{2}[-\/]\d{4}\b/', '', $cleanText);
        $cleanText = preg_replace('/[#$€£]\d+/', '', $cleanText);
        
        if (preg_match('/(?:\d[\s.,-]*){7,}/', $cleanText)) {
            return "Phone/Contact Number";
        }
        
        return false;
    }

    public function delete(Request $request)
    {
        $request->validate([
            'message_id' => 'required|exists:messages,id',
            'delete_type' => 'required|in:me,everyone'
        ]);

        $currentUser = Auth::user();
        $message = Message::findOrFail($request->message_id);

        $conversation = Conversation::with('participants')->findOrFail($message->conversation_id);
        if (!$conversation->participants->contains($currentUser)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($request->delete_type === 'everyone') {
            if ($message->sender_id !== $currentUser->id) {
                return response()->json(['message' => 'Only the sender can delete this message for everyone.'], 403);
            }

            $message->message = "🚫 This message was deleted";
            $message->file_path = null;
            $message->file_name = null;
            $message->file_size = 0;
            $message->message_type = 'deleted';
            $message->save();

            try {
                broadcast(new \App\Events\MessageDeleted($message->id, $message->conversation_id, 'everyone'))->toOthers();
            } catch (\Throwable $e) {
                // Ignore broadcasting error
            }

        } else {
            $deletedBy = is_array($message->deleted_by) ? $message->deleted_by : [];
            if (!in_array($currentUser->id, $deletedBy)) {
                $deletedBy[] = $currentUser->id;
                $message->deleted_by = $deletedBy;
                $message->save();
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Message deleted successfully.'
        ]);
    }

    public function clearChat(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:conversations,id'
        ]);

        $currentUser = Auth::user();
        $conversation = Conversation::with('participants')->findOrFail($request->conversation_id);
        
        if (!$conversation->participants->contains($currentUser)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Get all messages in the conversation
        $messages = Message::where('conversation_id', $request->conversation_id)->get();

        foreach ($messages as $message) {
            $deletedBy = is_array($message->deleted_by) ? $message->deleted_by : [];
            if (!in_array($currentUser->id, $deletedBy)) {
                $deletedBy[] = $currentUser->id;
                $message->deleted_by = $deletedBy;
                $message->save();
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Chat cleared successfully.'
        ]);
    }

    public function logCallFlag(Request $request)
    {
        $request->validate([
            'conversation_id' => 'nullable|exists:conversations,id',
            'transcript' => 'required|string',
            'violation_type' => 'required|string',
        ]);

        $currentUser = Auth::user();

        $flag = \App\Models\CallFlag::create([
            'conversation_id' => $request->conversation_id,
            'user_id' => $currentUser->id,
            'transcript' => $request->transcript,
            'violation_type' => $request->violation_type,
        ]);

        // If it is a real violation (not Clean), send Notification and Email
        if ($request->violation_type && $request->violation_type !== 'Clean') {
            try {
                // 1. Add UserNotification in Database
                $notification = new UserNotification();
                $notification->sent_by = 1; // Admin/System
                $notification->sent_to = $currentUser->id;
                $notification->type = 'security_warning';
                $notification->title = '⚠️ Security Warning: Call Violations Detected';
                $notification->description = "Your call was automatically terminated because you shared '{$request->violation_type}' details. Off-platform communication is strictly prohibited and your account is now flagged.";
                $notification->save();
            } catch (\Exception $e) {
                Log::error("Failed to save security notification: " . $e->getMessage());
            }

            try {
                // 2. Send detailed Warning Email to the User
                if ($currentUser->email) {
                    $toEmail = $currentUser->email;
                    $toName = ($currentUser->fname ? $currentUser->fname . ' ' . $currentUser->lname : $currentUser->name) ?: 'GrapeTask User';
                    $subject = "⚠️ URGENT: Security Warning & Account Policy Violation - GrapeTask";

                    $html = "
                    <!DOCTYPE html>
                    <html lang='en'>
                    <head>
                    <meta charset='UTF-8'>
                    <title>{$subject}</title>
                    </head>
                    <body style='margin:0;padding:0;background:#0f172a;font-family:\"Segoe UI\",Arial,sans-serif;color:#ffffff;'>
                      <table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#0f172a;'>
                        <tr>
                          <td align='center' style='padding:40px 15px;'>
                            <table width='600' cellpadding='0' cellspacing='0' border='0' style='background:#1e293b;border-radius:16px;border:1px solid rgba(239,68,68,0.2);box-shadow:0 10px 30px rgba(0,0,0,0.5);overflow:hidden;'>
                              <tr>
                                <td style='background:#ef4444;height:6px;'></td>
                              </tr>
                              <tr>
                                <td style='padding:32px 40px;'>
                                  <span style='font-size:24px;font-weight:800;color:#ef4444;letter-spacing:-0.5px;'>GrapeTask Security</span>
                                  <h1 style='margin:20px 0 10px 0;font-size:22px;font-weight:700;color:#ffffff;'>Policy Violation Warning</h1>
                                  <p style='font-size:15px;color:#cbd5e1;line-height:1.75;'>
                                    Hello <strong>{$toName}</strong>,
                                  </p>
                                  <p style='font-size:15px;color:#cbd5e1;line-height:1.75;'>
                                    Our automated security system has detected a violation of our Terms of Service during your ongoing voice call session.
                                  </p>
                                  <div style='background:rgba(239,68,68,0.1);border-left:4px solid #ef4444;padding:16px;border-radius:8px;margin:20px 0;color:#f87171;'>
                                    <strong>Detected Action:</strong> Sharing {$request->violation_type} details.<br>
                                    <strong>Automatic Action taken:</strong> Voice Call Terminated immediately.<br>
                                    <strong>Status:</strong> Your profile has been flagged for security review.
                                  </div>
                                  <p style='font-size:14px;color:#94a3b8;line-height:1.75;'>
                                    To maintain a safe and reliable marketplace, GrapeTask strictly prohibits sharing external contact details (such as phone numbers, emails, WhatsApp, Skype, or other platforms) or taking transactions off-platform.
                                  </p>
                                  <p style='font-size:15px;color:#cbd5e1;line-height:1.75;font-weight:600;'>
                                    ⚠️ Critical: Continuing to violate these guidelines will result in an immediate, permanent ban on your GrapeTask account without further warning.
                                  </p>
                                  <hr style='border:none;border-top:1px solid rgba(255,255,255,0.08);margin:30px 0;'>
                                  <p style='font-size:12px;color:#64748b;line-height:1.6;'>
                                    This is an automated security warning. Please do not reply to this email. You can view our policies on the official GrapeTask portal.
                                  </p>
                                </td>
                              </tr>
                            </table>
                          </td>
                        </tr>
                      </table>
                    </body>
                    </html>";

                    Mail::html($html, function ($msg) use ($toEmail, $toName, $subject) {
                        $msg->to($toEmail, $toName)->subject($subject);
                    });
                }
            } catch (\Exception $e) {
                Log::error("Failed to send security email warning: " . $e->getMessage());
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Call violation flagged and logged successfully.',
            'flag' => $flag
        ]);
    }
}
