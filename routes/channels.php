<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Conversation;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Yahan hum define karte hain ke kon sa user kis channel ko listen kar sakta hai.
|
*/

// 1. MAIN CHAT CHANNEL (Private)
// Iska naam wahi hona chahiye jo aap React mein use kar rahe hain: `conversation.${id}`
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    
    // First: Check user authenticated hai ya nahi
    if (!$user) {
        return false;
    }

    // Second: Check karein ke user is conversation ka hissa (participant) hai?
    $isParticipant = Conversation::where('id', $conversationId)
        ->whereHas('participants', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->exists();

    // Log for debugging (Investigator's check)
    if (!$isParticipant) {
        Log::warning("Unauthorized access attempt", [
            'user_id' => $user->id,
            'conversation_id' => $conversationId
        ]);
    }

    return $isParticipant;
});

// 2. PRESENCE CHANNEL (For Online/Offline Status)
// Yeh channel tab kaam aata hai jab humein "Who is online" dikhana ho
Broadcast::channel('user.presence', function ($user) {
    if (!$user) {
        return false;
    }
    
    // Yahan hum wo data bhejte hain jo dusre users ko dikhega
    return [
        'id' => $user->id, 
        'name' => $user->fname . ' ' . $user->lname,
        'image' => $user->image
    ];
});

// 3. GLOBAL STATUS CHANNEL (Agar aapne notifications ke liye rakha hai)
Broadcast::channel('global-status', function ($user) {
    return (bool) $user;
});

// 4. USER SPECIFIC NOTIFICATIONS
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});