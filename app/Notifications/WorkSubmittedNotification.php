<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class WorkSubmittedNotification extends Notification
{
    use Queueable;

    protected $order;
    protected $expert;

    /**
     * @param $order (Order model object)
     * @param $expert (User model object - the seller)
     */
    public function __construct($order, $expert)
    {
        $this->order = $order;
        $this->expert = $expert;
    }

    public function via($notifiable): array
    {
        // 'mail' for Email, 'database' for Bell icon/Dashboard
        return ['mail', 'database'];
    }

public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('🛠️ Action Required: Expert ne Kaam Submit kar diya hai!')
            ->view('emails.work_submitted', [
                'order' => $this->order,
                'expert' => $this->expert,
                'notifiable' => $notifiable
            ]);
    }

    public function toDatabase($notifiable): array
    {
        return [
            'order_id'   => $this->order->id,
            'message'    => "ЁЯЫая╕П Expert " . $this->expert->fname . " ne Order #" . $this->order->id . " ki files submit kar di hain. Review karein.",
            'type'       => "work_submitted",
            'action_url' => "/orders/" . $this->order->id,
        ];
    }
}