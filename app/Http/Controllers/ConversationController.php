<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
 use Illuminate\Support\Facades\DB;
class ConversationController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $conversations = Conversation::whereHas('participants', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with(['participants', 'order', 'messages' => function ($query) {
            $query->latest()->limit(1);
        }])->get();

        $formattedConversations = $conversations->map(function ($conversation) use ($user) {
            $otherUsers = $conversation->participants->filter(function($p) use ($user) {
                return $p->id !== $user->id;
            });
            $otherUser = $otherUsers->first();
            $lastMessage = $conversation->messages->first();
            
            // For group chat, a message is unread if not sent by current user and has read = false
            $unreadCount = $conversation->messages()
                ->where('sender_id', '!=', $user->id)
                ->where('read', false)
                ->count();

            return [
                'id' => $conversation->id,
                'is_group' => (bool)$conversation->is_group,
                'order_id' => $conversation->order_id,
                'order_status' => $conversation->order?->status,
                'title' => $conversation->title,
                'participants' => $conversation->participants,
                'user' => $otherUser,
                'lastMessage' => $lastMessage?->message,
                'lastMessageTime' => $lastMessage?->created_at,
                'unreadCount' => $unreadCount,
                'updated_at' => $conversation->updated_at,
            ];
        });

        return response()->json($formattedConversations);
    }

    public function show($conversationId)
    {
        $user = Auth::user();

        $conversation = Conversation::with(['participants', 'order'])->findOrFail($conversationId);

        if (!$conversation->participants->contains($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'conversation' => $conversation,
            'participants' => $conversation->participants,
        ]);
    }



public function store(Request $request)
{
    Log::info('Creating conv', ['request is' => $request->all()]);

    $request->validate([
        'participant_id' => 'required|exists:users,id',
    ]);

    $currentUser = Auth::user();
    $otherUserId = $request->participant_id;

    // Try to find existing conversation between current user and participant
    $conversation = Conversation::whereHas('participants', function ($query) use ($currentUser) {
        $query->where('user_id', $currentUser->id);
    })->whereHas('participants', function ($query) use ($otherUserId) {
        $query->where('user_id', $otherUserId);
    })->first();

    if (!$conversation) {
        DB::transaction(function () use ($currentUser, $otherUserId, &$conversation) {
            $conversation = Conversation::create();
            $conversation->participants()->attach([$currentUser->id, $otherUserId]);
        });
    }

    // Load participants and messages with constraints
    $conversation->load([
        'participants' => function ($query) use ($currentUser) {
            $query->where('users.id', '!=', $currentUser->id);
        },
        'messages' => function ($query) {
            $query->latest()->limit(1);
        },
    ]);

    $otherUser = $conversation->participants->first();
    $lastMessage = $conversation->messages->first();

    $unreadCount = $conversation->messages()
        ->where('receiver_id', $currentUser->id)
        ->where('read', false)
        ->count();

    $response = [
        'id' => $conversation->id,
        'user' => $otherUser,
        'lastMessage' => $lastMessage?->message,
        'lastMessageTime' => $lastMessage?->created_at,
        'unreadCount' => $unreadCount,
        'updated_at' => $conversation->updated_at,
    ];

    return response()->json($response, 201);
}



    public function markAsRead($conversationId)
    {
        $user = Auth::user();

        $conversation = Conversation::with('participants')->findOrFail($conversationId);

        if (!$conversation->participants->contains($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $messages = $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->get();

        foreach ($messages as $message) {
            $readBy = is_array($message->read_by) ? $message->read_by : [];
            $alreadyRead = false;
            foreach ($readBy as $viewer) {
                if (isset($viewer['id']) && $viewer['id'] == $user->id) {
                    $alreadyRead = true;
                    break;
                }
            }
            if (!$alreadyRead) {
                $readBy[] = [
                    'id' => $user->id,
                    'name' => trim($user->fname . ' ' . $user->lname) ?: $user->name,
                    'role' => $user->role,
                    'time' => now()->toIso8601String()
                ];
                $message->read_by = $readBy;
                $message->read = true;
                $message->save();
            }
        }

        return response()->json(['message' => 'Conversation marked as read']);
    }
}
