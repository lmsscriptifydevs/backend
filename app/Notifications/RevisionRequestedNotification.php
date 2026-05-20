<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class RevisionRequestedNotification extends Notification
{
    use Queueable;

    protected $order;
    protected $revisionNotes;

    public function __construct($order, $revisionNotes)
    {
        $this->order = $order;
        $this->revisionNotes = $revisionNotes;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('🔄 Client ne Order mein kuch changes (Revision) mangi hain.')
            ->view('emails.revision_requested', [
                'order' => $this->order,
                'revisionNotes' => $this->revisionNotes,
                'notifiable' => $notifiable
            ]);
    }

    public function toDatabase($notifiable)
    {
        return [
            'order_id'   => $this->order->id,
            'message'    => "ðŸ”„ Revision Requested! Client ne Order #" . $this->order->id . " par changes mangi hain.",
            'type'       => "revision_requested",
            'action_url' => "/orders/" . $this->order->id,
        ];
    }
}