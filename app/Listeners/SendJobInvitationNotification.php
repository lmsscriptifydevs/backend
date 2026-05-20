<?php

namespace App\Listeners;

use App\Events\JobInvitationCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendJobInvitationNotification
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\JobInvitationCreated  $event
     * @return void
     */
    public function handle(JobInvitationCreated $event)
    {
        $jobInvitation = $event->jobInvitation;
        $data = $event->data;

        // Your notification logic here
        // For example:
        $jobInvitation->user->notify(new MyNotification($data));
    }
}
