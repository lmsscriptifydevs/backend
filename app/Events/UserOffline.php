<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserOffline implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $userName;
    public $lastSeen;

    public function __construct($userId, $userName, $lastSeen = null)
    {
        $this->userId = $userId;
        $this->userName = $userName;
        $this->lastSeen = $lastSeen ?: now();
    }

// UserOnline.php aur UserOffline.php dono mein change karein
public function broadcastOn()
{
    // Channel ki jagah PresenceChannel likhna hai
    return new PresenceChannel('user.presence');
}

    public function broadcastWith()
    {
        return [
            'user_id' => $this->userId,
            'user_name' => $this->userName,
            'status' => 'offline',
            'last_seen' => $this->lastSeen,
            'timestamp' => now()->toISOString(),
        ];
    }

    public function broadcastAs()
    {
        return 'user.offline';
    }
}
