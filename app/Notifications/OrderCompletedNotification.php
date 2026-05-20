<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class OrderCompletedNotification extends Notification
{
    use Queueable;

    protected $order;
    protected $payoutData;

    /**
     * Create a new notification instance.
     *
     * @param $order (Order model object)
     * @param array $payoutData (Optional payout details for seller/bidder)
     */
    public function __construct($order, $payoutData = [])
    {
        $this->order = $order;
        $this->payoutData = $payoutData;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        // 'mail' se email jayegi, 'database' se DB table (notifications) mein save hoga
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        // User ka role check kar rahe hain
        $role = $notifiable->role;
        
        // Dynamic subject line
        $subject = '🎉 Order Completed - Order #' . $this->order->id;

        // Hamara custom Premium Mono UI blade template call kar rahe hain
        return (new MailMessage)
            ->subject($subject)
            ->view('emails.order_completed', [
                'order'      => $this->order,
                'payoutData' => $this->payoutData,
                'notifiable' => $notifiable,
                'role'       => $role
            ]);
    }

    /**
     * Get the array representation of the notification.
     * Ye data DB ke 'data' column mein JSON ban kar save hoga (Bell icon ke liye)
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toDatabase($notifiable)
    {
        $role = $notifiable->role;
        $message = "";
        $type = "order_completed";

        if ($role === 'Client') {
            $message = "Your Order #{$this->order->id} is now complete. Please leave a review!";
        } elseif ($role === 'bidder/company representative/middleman') {
            $message = "Order #{$this->order->id} finished! Your commission has been added.";
            $type = "payout_received";
        } else {
            // Normal Seller/Expert
            $message = "Order #{$this->order->id} completed! Check your wallet for the payout.";
            $type = "payout_received";
        }

        return [
            'order_id'   => $this->order->id,
            'message'    => $message,
            'amount'     => $this->payoutData['amount'] ?? $this->order->price,
            'type'       => $type,
            'action_url' => "/orders/" . $this->order->id,
        ];
    }
}