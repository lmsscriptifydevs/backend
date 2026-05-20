<?php

namespace App\Http\Controllers;

use App\Models\JobInvitation;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class JobInvitationController extends Controller
{
    /**
     * Get all job invitations for a specific expert
     */
    public function getExpertJobInvitations($expertId)
    {
        $jobInvitations = JobInvitation::where('expert_id', $expertId)
            ->with(['buyerRequest', 'client', 'bd', 'offer', 'order'])
            ->get();

        if ($jobInvitations->isEmpty()) {
            return response()->json([
                'message'         => 'No job invitations found for this expert.',
                'job_invitations' => []
            ], 200);
        }

        return response()->json([
            'job_invitations' => $jobInvitations
        ], 200);
    }

    /**
     * Reject a job invitation
     */
    public function rejectJobInvitation($invitationId)
    {
        Log::info("rejectJobInvitation called", ['invitation_id' => $invitationId]);

        $invitation = JobInvitation::find($invitationId);

        if (!$invitation) {
            return response()->json(['message' => 'Invitation not found.'], 404);
        }

        if (in_array($invitation->status, ['Accepted', 'rejected'])) {
            return response()->json([
                'message'    => 'Invitation already ' . $invitation->status . '.',
                'invitation' => $invitation
            ], 200);
        }

        $invitation->status = 'rejected';
        $invitation->save();

        Log::info("Invitation rejected", ['invitation_id' => $invitationId]);

        return response()->json([
            'message'    => 'Job invitation rejected.',
            'invitation' => $invitation
        ], 200);
    }
}