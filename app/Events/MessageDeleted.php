<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $messageId;
    public $conversationId;
    public $deleteType;

    public function __construct($messageId, $conversationId, $deleteType)
    {
        $this->messageId = $messageId;
        $this->conversationId = $conversationId;
        $this->deleteType = $deleteType;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('conversation.' . $this->conversationId);
    }

    public function broadcastWith()
    {
        return [
            'message_id' => $this->messageId,
            'conversation_id' => $this->conversationId,
            'delete_type' => $this->deleteType
        ];
    }

    public function broadcastAs()
    {
        return 'message.deleted';
    }
}
