<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class ExpertJobInvitationNotification extends Notification
{
    use Queueable;

    protected $bd;
    protected $buyerRequest;
    protected $invitation;

    public function __construct($bd, $buyerRequest, $invitation)
    {
        $this->bd = $bd;
        $this->buyerRequest = $buyerRequest;
        $this->invitation = $invitation;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        // Fix 1 & 2: Asal emoji lagaya aur optional() use kiya
        $bdName = optional($this->bd)->fname ?? 'BD';
        $subject = '🎯 Nayi Job Invitation! ' . $bdName . ' ne aapko ek project par invite kiya hai.';

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.expert_job_invitation', [
                'bd'           => $this->bd,
                'buyerRequest' => $this->buyerRequest,
                'invitation'   => $this->invitation,
                'notifiable'   => $notifiable
            ]);
    }

    public function toDatabase($notifiable)
    {
        // Fix 1 & 2: Asal emoji lagaya aur optional() use kiya
        $bdName = optional($this->bd)->fname ?? 'BD';
        $requestTitle = optional($this->buyerRequest)->title ?? 'Project';

        return [
            'invitation_id' => optional($this->invitation)->id,
            'message'       => "🎯 Job Invitation! " . $bdName . " ne aapko '" . $requestTitle . "' ke liye invite kiya hai.",
            'type'          => "job_invitation",
            'action_url'    => "/job-invitations/" . optional($this->invitation)->id,
        ];
    }
}