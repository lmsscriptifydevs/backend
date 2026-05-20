<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class NewOrderNotification extends Notification
{
    use Queueable;

    protected $order;
    protected $buyer;

    // Order aur Buyer ka data receive karne ke liye
    public function __construct($order, $buyer)
    {
        $this->order = $order;
        $this->buyer = $buyer;
    }

    public function via($notifiable)
    {
        // 'mail' se email jayegi, 'database' se DB table mein notification save hogi
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        // Variables set kar rahe hain
        $gigTitle = $this->order->gig_title ?? 'aapke Gig'; 
        $price = $this->order->price ?? 0;
        $buyerName = $this->buyer->fname . ' ' . $this->buyer->lname;

        return (new MailMessage)
            ->subject('🎉 Mubarak ho! Aapko ek naya order mila hai!')
            ->view('emails.new_order', [
                'order'      => $this->order,
                'notifiable' => $notifiable,
                'gigTitle'   => $gigTitle,
                'price'      => $price,
                'buyerName'  => $buyerName
            ]);
    }

    public function toDatabase($notifiable)
    {
        // Ye data DB ke 'data' column mein JSON ban kar save hoga
        return [
            'order_id'   => $this->order->id,
            'message'    => "🎉 Naya Order! Aapko $" . ($this->order->price ?? 0) . " ka ek naya order mila hai.",
            'type'       => "new_order",
            'action_url' => "/orders/" . $this->order->id,
        ];
    }
}