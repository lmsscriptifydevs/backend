<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class PaymentVerifiedNotification extends Notification
{
    use Queueable;

    protected $order;
    protected $roleType; // 'seller' ya 'client' check karne ke liye

    public function __construct($order, $roleType)
    {
        $this->order = $order;
        $this->roleType = $roleType;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

public function toMail($notifiable)
    {
        // Role ke hisab se email ka subject set karein
        $subject = $this->roleType === 'seller' 
            ? '🚀 Payment Verified! Ab aap kaam shuru kar sakte hain.' 
            : '✅ Payment Confirmed! Project Started.';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.payment_verified', [
                'order'      => $this->order,
                'roleType'   => $this->roleType,
                'notifiable' => $notifiable
            ]);
    }

    public function toDatabase($notifiable)
    {
        if ($this->roleType === 'seller') {
            $message = "ðŸš€ Payment Verified! Order #" . $this->order->id . " par kaam shuru karein.";
        } else {
            $message = "âœ… Payment Confirmed! Order #" . $this->order->id . " ka kaam shuru ho chuka hai.";
        }

        return [
            'order_id'   => $this->order->id,
            'message'    => $message,
            'type'       => "payment_verified",
            'action_url' => "/orders/" . $this->order->id,
        ];
    }
}