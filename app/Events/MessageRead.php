<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageRead implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $conversationId;
    public $messageIds;
    public $readByUserId;
    public $readByUserName;

    public function __construct($conversationId, $messageIds, $readByUserId, $readByUserName)
    {
        $this->conversationId = $conversationId;
        $this->messageIds = is_array($messageIds) ? $messageIds : [$messageIds];
        $this->readByUserId = $readByUserId;
        $this->readByUserName = $readByUserName;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('conversation.' . $this->conversationId);
    }

    public function broadcastWith()
    {
        return [
            'conversation_id' => $this->conversationId,
            'message_ids' => $this->messageIds,
            'read_by_user_id' => $this->readByUserId,
            'read_by_user_name' => $this->readByUserName,
            'read_at' => now()->toISOString(),
        ];
    }

    public function broadcastAs()
    {
        return 'message.read';
    }
}
