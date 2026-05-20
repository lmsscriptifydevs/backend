<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// ✅ Class ka naam File ke naam se match hona chahiye
class ExpertInvitationResponseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $order;
    protected $client;

    /**
     * Controller se $order aur $client pass ho rahe hain
     */
    public function __construct($order, $client)
    {
        $this->order = $order;
        $this->client = $client;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        // 🎯 Professional Subject
        $subject = '🎉 Offer Accepted! Order #' . $this->order->id . ' has been started.';

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Hello ' . $notifiable->fname . '!')
            ->line('Great news! The client **' . $this->client->fname . '** has accepted the offer.')
            ->line('**Order Details:**')
            ->line('📦 Order ID: #' . $this->order->id)
            ->line('💰 Amount: $' . number_format($this->order->price, 2))
            ->line('💳 Payment Method: ' . ucfirst($this->order->payment_method))
            ->action('View Order Details', url('/orders/' . $this->order->id))
            ->line('Please review the transaction and begin work if everything is in order.')
            ->line('Thank you for using GrapeTask!');
    }

    public function toDatabase($notifiable)
    {
        return [
            'order_id' => $this->order->id,
            'message'  => "✅ Offer Accepted! " . $this->client->fname . " ne Order #" . $this->order->id . " shuru kar diya hai.",
            'type'     => "offer_accepted",
            'action_url' => "/orders/" . $this->order->id,
        ];
    }
}