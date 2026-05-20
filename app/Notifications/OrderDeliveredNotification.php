<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class OrderDeliveredNotification extends Notification
{
    use Queueable;

    protected $order;
    protected $buyerName;
    protected $sellerName;

    public function __construct($order)
    {
        $this->order = $order;
        // Relationships load kar ke naam nikal rahe hain
        $this->buyerName = $order->client->fname . ' ' . $order->client->lname;
        $this->sellerName = $order->seller->fname . ' ' . $order->seller->lname;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('📦 Aapka Order Deliver Ho Gaya Hai! Fauran Check Karein.')
            ->view('emails.order_delivered', [
                'order'      => $this->order,
                'buyerName'  => $this->buyerName,
                'sellerName' => $this->sellerName
            ]);
    }

    public function toDatabase($notifiable)
    {
        return [
            'order_id'   => $this->order->id,
            'message'    => "ðŸ“¦ Order Delivered! " . $this->sellerName . " ne aapka order deliver kar diya hai. Fauran check karein.",
            'type'       => "order_delivered",
            'action_url' => "/orders/" . $this->order->id,
        ];
    }
}