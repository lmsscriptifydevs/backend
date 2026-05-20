<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BdTask;
use App\Models\BdTaskProposal;
use App\Models\Bid;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\MyNotification;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BdExpertController extends Controller
{
    // ═══════════════════════════════════════════════════════════════
    //  EMAIL HELPER — Reusable branded HTML email sender
    // ═══════════════════════════════════════════════════════════════
    private function sendEmail(
        string $toEmail,
        string $toName,
        string $subject,
        string $heading,
        string $bodyHtml,
        string $btnText   = '',
        string $btnUrl    = '',
        string $accentColor = '#f0591f'
    ): void {
        try {
            $btn = '';
            if ($btnText && $btnUrl) {
                $btn = "
                <div style='text-align:center;margin:32px 0;'>
                    <a href='{$btnUrl}'
                       style='background:{$accentColor};color:#ffffff;padding:14px 32px;
                              text-decoration:none;border-radius:8px;font-weight:700;
                              font-size:15px;letter-spacing:0.5px;display:inline-block;'>
                        {$btnText}
                    </a>
                </div>";
            }

            $html = "
<!DOCTYPE html>
<html lang='en'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width,initial-scale=1.0'>
<title>{$subject}</title>
</head>
<body style='margin:0;padding:0;background:#020617;font-family:\"Segoe UI\",Arial,sans-serif;'>
  <table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#020617;'>
    <tr><td align='center' style='padding:40px 15px;'>
      <table width='620' cellpadding='0' cellspacing='0' border='0'
             style='background:#0a0e1a;border-radius:16px;border:1px solid rgba(255, 255, 255, 0.06);
                    box-shadow:0 4px 24px rgba(0,0,0,0.4);overflow:hidden;'>
        <tr><td style='background:{$accentColor};height:6px;'></td></tr>
        <tr>
          <td style='padding:28px 40px 0;'>
            <span style='font-size:22px;font-weight:800;color:{$accentColor};letter-spacing:-0.5px;'>
              GrapeTask
            </span>
          </td>
        </tr>
        <tr>
          <td style='padding:24px 40px 0;'>
            <h1 style='margin:0;font-size:24px;font-weight:700;color:#ffffff;line-height:1.3;'>{$heading}</h1>
          </td>
        </tr>
        <tr>
          <td style='padding:18px 40px 0;font-size:15px;color:#d4d4d8;line-height:1.75;'>{$bodyHtml}</td>
        </tr>
        <tr><td style='padding:0 40px;'>{$btn}</td></tr>
        <tr>
          <td style='padding:28px 40px 0;'>
            <hr style='border:none;border-top:1px solid rgba(255, 255, 255, 0.06);margin:0;'>
          </td>
        </tr>
        <tr>
          <td style='padding:20px 40px 32px;font-size:12px;color:#71717a;line-height:1.6;'>
            You received this email because you have an account on
            <a href='https://grapetask.com' style='color:{$accentColor};text-decoration:none;'>GrapeTask</a>.<br><br>
            &copy; " . date('Y') . " GrapeTask &mdash; All rights reserved.
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>";

            Mail::html($html, function ($msg) use ($toEmail, $toName, $subject) {
                $msg->to($toEmail, $toName)->subject($subject);
            });

            Log::info("✅ Email sent: [{$subject}] → {$toEmail}");

        } catch (\Exception $e) {
            Log::error("❌ Email failed: [{$subject}] → {$toEmail} | " . $e->getMessage());
        }
    }

    /**
     * BD creates a new task for Experts
     */
    public function createBdTask(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category_id' => 'required|integer',
            'sub_category_id' => 'required|integer',
            'price' => 'required|numeric',
            'delivery_date' => 'required|date',
        ]);

        $user = Auth::user();

        $task = BdTask::create([
            'bd_id' => $user->id, 
            'title' => $request->title,
            'description' => $request->description,
            'category_id' => $request->category_id,
            'sub_category_id' => $request->sub_category_id,
            'price' => $request->price,
            'delivery_date' => $request->delivery_date,
            'status' => 'active',
        ]);

        // ── DB Notification ──────────────────────────────────────
        if ($user) {
            Notification::send($user, new MyNotification([
                'from_name'  => 'System',
                'email_type' => 'task_created',
                'message'    => "Your task '{$task->title}' is now live.",
                'action_url' => "/bd-tasks"
            ]));
        }

        // ── EMAIL to BD ──────────────────────────────────────
        if ($user && $user->email) {
            $this->sendEmail(
                $user->email,
                $user->fname . ' ' . $user->lname,
                "✅ Task Posted Successfully — {$task->title} | GrapeTask",
                "Your Task is Live! 🎉",
                "<p>Hello <strong>{$user->fname}</strong>,</p>
                 <p>Your task <strong>{$task->title}</strong> has been successfully posted for experts.</p>
                 <p>Experts will now be able to view and submit proposals for your task.</p>",
                'View My Tasks',
                url('/bd-tasks'),
                '#6C47FF'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Task posted successfully for experts!',
            'task' => $task
        ]);
    }

    /**
     * BD gets all tasks they have created
     */
    public function getBdTasks(Request $request)
    {
        $tasks = BdTask::where('bd_id', Auth::id())
            ->withCount([
                'proposals as total_proposals',
                'proposals as pending_proposals' => function ($query) {
                    $query->where('status', 'pending');
                },
                'proposals as accepted_proposals' => function ($query) {
                    $query->where('status', 'accepted');
                },
                'proposals as rejected_proposals' => function ($query) {
                    $query->where('status', 'rejected');
                }
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'tasks' => $tasks
        ]);
    }

    /**
     * Expert gets all active tasks posted by BDs
     */
    public function getExpertTasks(Request $request)
    {
        $expertId = Auth::id();

        // Using JOIN to avoid User model dependency issues
        $tasks = BdTask::select('bd_tasks.*', 'users.fname as bd_name', 'users.image as bd_image')
            ->leftJoin('users', 'bd_tasks.bd_id', '=', 'users.id')
            ->where('bd_tasks.status', 'active')
            ->withCount('proposals')
            ->orderBy('bd_tasks.created_at', 'desc')
            ->get()
            ->map(function ($task) use ($expertId) {
                $proposal = DB::table('bd_task_proposals')
                    ->where('task_id', $task->id)
                    ->where('expert_id', $expertId)
                    ->latest('created_at')
                    ->first();
                
                $task->has_applied = $proposal ? true : false;
                $task->proposal_status = $proposal ? $proposal->status : null;

                return $task;
            });

        return response()->json([
            'success' => true,
            'tasks' => $tasks
        ]);
    }

    /**
     * Expert gets all their submitted proposals (history)
     */
    public function getExpertProposalsHistory(Request $request)
    {
        $expertId = Auth::id();

        $proposals = BdTaskProposal::select(
                'bd_task_proposals.*',
                'bd_tasks.title as task_title',
                'bd_tasks.description as task_description',
                'bd_tasks.status as task_status',
                'users.fname as bd_name',
                'users.image as bd_image'
            )
            ->join('bd_tasks', 'bd_task_proposals.task_id', '=', 'bd_tasks.id')
            ->leftJoin('users', 'bd_tasks.bd_id', '=', 'users.id')
            ->where('bd_task_proposals.expert_id', $expertId)
            ->orderBy('bd_task_proposals.created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'proposals' => $proposals
        ]);
    }

    /**
     * Expert submits a proposal to a BD's task
     */
    public function submitProposal(Request $request)
    {
        $request->validate([
            'task_id' => 'required|exists:bd_tasks,id',
            'price' => 'required|numeric',
            'delivery_date' => 'required|date',
            'cover_letter' => 'required|string',
        ]);

        $task = BdTask::findOrFail($request->task_id);
        
        // Check if task is still active (not assigned or completed)
        if ($task->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'This task is no longer accepting proposals. It has already been assigned.'
            ], 400);
        }

        // Check if task has reached the 30 proposals limit
        if (BdTaskProposal::where('task_id', $task->id)->count() >= 30) {
            return response()->json([
                'success' => false,
                'message' => 'This task has reached the maximum limit of 30 proposals.'
            ], 400);
        }

        // Logic to calculate required bids: 
        // e.g. amount 5 => 2 bids, amount 10 => 5 bids
        $requiredBids = max(1, floor($task->price / 2));

        $user = Auth::user();
        
        // Check if user has enough bids
        // (Using available_bids as requested by the user from the users table)
        $available = $user->available_bids ?? $user->total_bids;

        if ($available < $requiredBids) {
            return response()->json([
                'success' => false,
                'message' => "Insufficient bids! You need {$requiredBids} bids to apply for this task."
            ], 400); // 400 Bad Request
        }

        // Deduct the bids and create proposal inside a transaction
        $proposal = DB::transaction(function () use ($user, $request, $requiredBids) {
            // 1. Decrement user's available bids
            if (isset($user->available_bids)) {
                $user->decrement('available_bids', $requiredBids);
            } else {
                $user->decrement('total_bids', $requiredBids);
            }

            // 2. Create the spend record in the Bid table
            Bid::create([
                'user_id' => $user->id,
                'type'    => 'spend',
                'amount'  => $requiredBids,
                'reason'  => 'proposal_submission'
            ]);

            // 3. Create the proposal
            return BdTaskProposal::create([
                'task_id'       => $request->task_id,
                'expert_id'     => $user->id,
                'price'         => $request->price,
                'delivery_date' => $request->delivery_date,
                'cover_letter'  => $request->cover_letter,
                'status'        => 'pending',
            ]);
        });

        $bdUser = $task->bd;

        // ── DB Notification to BD ──────────────────────────────────────
        if ($bdUser) {
            Notification::send($bdUser, new MyNotification([
                'from_name'  => $user->fname ?? 'Expert',
                'email_type' => 'new_proposal',
                'message'    => "{$user->fname} submitted a proposal for '{$task->title}'.",
                'action_url' => "/bd-received-proposals?taskId=" . $task->id
            ]));
        }

        // ── EMAIL to BD ──────────────────────────────────────
        if ($bdUser && $bdUser->email) {
            $this->sendEmail(
                $bdUser->email,
                $bdUser->fname . ' ' . $bdUser->lname,
                "📩 New Proposal Received — Task: {$task->title} | GrapeTask",
                "You've Got a New Proposal! 📩",
                "<p>Hello <strong>{$bdUser->fname}</strong>,</p>
                 <p>Great news! <strong>{$user->fname} {$user->lname}</strong> just submitted a proposal for your task.</p>
                 <table width='100%' style='background:#F9F9FF;border-radius:8px;padding:16px;border-left:4px solid #6C47FF;margin:16px 0;'>
                   <tr><td style='padding:4px 0;'><strong>Task:</strong></td><td>{$task->title}</td></tr>
                   <tr><td style='padding:4px 0;'><strong>Expert:</strong></td><td>{$user->fname} {$user->lname}</td></tr>
                   <tr><td style='padding:4px 0;'><strong>Bid Price:</strong></td><td>\${$proposal->price}</td></tr>
                 </table>
                 <p>Log in to GrapeTask to review the proposal and take action. 🚀</p>",
                'Review Proposals',
                url('/bd-received-proposals?taskId=' . $task->id),
                '#6C47FF'
            );
        }

        // ── EMAIL to EXPERT ──────────────────────────────────────
        if ($user && $user->email) {
            $this->sendEmail(
                $user->email,
                $user->fname . ' ' . $user->lname,
                "✅ Proposal Sent Successfully — Task: {$task->title} | GrapeTask",
                "Your Proposal is Sent! 🎉",
                "<p>Hello <strong>{$user->fname}</strong>,</p>
                 <p>Your proposal for the task <strong>{$task->title}</strong> has been successfully submitted to the Business Developer.</p>
                 <p><strong>{$requiredBids} bids</strong> have been deducted from your account.</p>",
                'View My Proposals',
                url('/expert-bd-tasks'),
                '#10B981'
            );
        }

        return response()->json([
            'success' => true,
            'message' => "Proposal sent successfully! {$requiredBids} bids were deducted.",
            'proposal' => $proposal
        ]);
    }

    /**
     * BD gets proposals received on their tasks
     */
    public function getReceivedProposals(Request $request)
    {
        $bdId = Auth::id();
        $taskId = $request->query('task_id');

        // Using JOIN to avoid User model dependency issues
        $query = BdTaskProposal::select(
                'bd_task_proposals.*', 
                'users.fname as expert_name', 
                'users.image as expert_image', 
                'bd_tasks.title as task_title'
            )
            ->join('bd_tasks', 'bd_task_proposals.task_id', '=', 'bd_tasks.id')
            ->join('users', 'bd_task_proposals.expert_id', '=', 'users.id')
            ->where('bd_tasks.bd_id', $bdId)
            // Removed ->where('status', 'pending') so it shows history (accepted/rejected too)
            ->orderBy('bd_task_proposals.created_at', 'desc');

        if ($taskId) {
            $query->where('bd_task_proposals.task_id', $taskId);
        }

        $proposals = $query->get();

        // Calculate overall stats for the BD (or for the specific task if filtered)
        $statsQuery = BdTaskProposal::whereHas('task', function ($q) use ($bdId) {
            $q->where('bd_id', $bdId);
        });
        
        if ($taskId) {
            $statsQuery->where('task_id', $taskId);
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'pending' => (clone $statsQuery)->where('status', 'pending')->count(),
            'accepted' => (clone $statsQuery)->where('status', 'accepted')->count(),
            'rejected' => (clone $statsQuery)->where('status', 'rejected')->count(),
        ];

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'proposals' => $proposals
        ]);
    }

    /**
     * BD accepts or rejects a proposal
     */
    public function proposalAction(Request $request)
    {
        $request->validate([
            'proposal_id' => 'required|exists:bd_task_proposals,id',
            'action' => 'required|in:accept,reject',
        ]);

        $proposal = BdTaskProposal::findOrFail($request->proposal_id);
        
        $status = $request->action === 'accept' ? 'accepted' : 'rejected';
        $proposal->update(['status' => $status]);

        $task = BdTask::find($proposal->task_id);

        if ($status === 'accepted') {
            // Update the task status to prevent further proposals
            if ($task) {
                $task->update(['status' => 'completed']);
            }
            
            // Optionally reject all other pending proposals for this task
            BdTaskProposal::where('task_id', $proposal->task_id)
                ->where('id', '!=', $proposal->id)
                ->where('status', 'pending')
                ->update(['status' => 'rejected']);
                
            // ── CREATE THE ORDER IN THE SYSTEM ───────────────────────
            try {
                // 1. Create an Offer first (Required because 'offer_id' cannot be null in 'orders' table)
                $offer = \App\Models\Offer::create([
                    'user_id'     => $task->bd_id,         // BD id
                    'buyer_id'    => $task->bd_id,         // BD acts as the client
                    'expert_id'   => $proposal->expert_id, // The Expert
                    'price'       => $proposal->price,
                    'date'        => $proposal->delivery_date,
                    'description' => 'BD Task: ' . $task->title,
                    'status'      => 'accepted',
                ]);

                // 2. Create the Order linked to the new Offer
                \App\Models\Order::create([
                    'offer_id'  => $offer->id,
                    'seller_id' => $proposal->expert_id,
                    'client_id' => $task->bd_id, 
                    'bd_id'     => $task->bd_id,
                    'price'     => $proposal->price,
                    'status'    => 'Project Started',
                    'type'      => 'custom',
                ]);
            } catch (\Throwable $e) {
                Log::error('Order creation failed in proposalAction', ['error' => $e->getMessage()]);
                
                // Return the error so the frontend can catch it and we can see what's missing
                return response()->json([
                    'success' => false,
                    'message' => 'Proposal accepted, but order creation failed: ' . $e->getMessage()
                ], 500);
            }
        }

        $expertUser = $proposal->expert;
        $statusColor = $status === 'accepted' ? '#10B981' : '#EF4444';
        $statusEmoji = $status === 'accepted' ? '🎉' : '❌';

        // ── DB Notification to EXPERT ──────────────────────────────────────
        if ($expertUser && $task) {
            $bdName = $task->bd ? $task->bd->fname : 'BD';
            Notification::send($expertUser, new MyNotification([
                'from_name'  => $bdName,
                'email_type' => "proposal_{$status}",
                'message'    => "Your proposal for '{$task->title}' was {$status}.",
                'action_url' => "/expert-bd-tasks"
            ]));
        }

        // ── EMAIL to EXPERT ──────────────────────────────────────
        if ($expertUser && $expertUser->email && $task) {
            $this->sendEmail(
                $expertUser->email,
                $expertUser->fname . ' ' . $expertUser->lname,
                "{$statusEmoji} Proposal " . ucfirst($status) . " — Task: {$task->title} | GrapeTask",
                "Proposal " . ucfirst($status) . " {$statusEmoji}",
                "<p>Hello <strong>{$expertUser->fname}</strong>,</p>
                 <p>Your proposal for the task <strong>{$task->title}</strong> has been <strong>{$status}</strong> by the Business Developer.</p>",
                'View My Proposals',
                url('/expert-bd-tasks'),
                $statusColor
            );
        }

        return response()->json([
            'success' => true,
            'message' => "Proposal {$status} successfully!"
        ]);
    }
}
