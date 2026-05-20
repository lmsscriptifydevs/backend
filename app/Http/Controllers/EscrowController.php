<?php


namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\EscrowService;
use App\Models\Project;
use App\Models\EscrowTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EscrowController extends Controller
{
    protected $escrowService;

    public function __construct(EscrowService $escrowService)
    {
        $this->escrowService = $escrowService;
    }

    /**
     * Create escrow transaction for a project
     */
    public function createEscrowTransaction(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'amount' => 'required|numeric|min:1',
        ]);

        try {
            DB::beginTransaction();

            $project = Project::with(['client', 'freelancer'])->findOrFail($request->project_id);

            // Check if escrow already exists
            $existingEscrow = EscrowTransaction::where('project_id', $project->id)
                ->whereIn('status', ['pending', 'funded'])
                ->first();

            if ($existingEscrow) {
                return response()->json([
                    'success' => false,
                    'message' => 'Escrow already exists for this project'
                ], 400);
            }

            // Prepare data for escrow API
            $escrowData = [
                'amount' => $request->amount,
                'currency' => 'USD',
                'description' => 'Freelance Project: ' . $project->title,
                'project_title' => $project->title,
                'project_description' => $project->description,
                'escrow_fee' => $request->amount * 0.025, // 2.5% fee example
                'buyer' => [
                    'first_name' => $project->client->first_name,
                    'last_name' => $project->client->last_name,
                    'email' => $project->client->email,
                ],
                'seller' => [
                    'first_name' => $project->freelancer->first_name,
                    'last_name' => $project->freelancer->last_name,
                    'email' => $project->freelancer->email,
                ]
            ];

            // Create transaction via escrow API
            $result = $this->escrowService->createTransaction($escrowData);

            if (!$result['success']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => $result['error']
                ], 400);
            }

            // Save transaction to database
            $escrowTransaction = EscrowTransaction::create([
                'project_id' => $project->id,
                'client_id' => $project->client_id,
                'freelancer_id' => $project->freelancer_id,
                'escrow_transaction_id' => $result['data']['id'],
                'amount' => $request->amount,
                'status' => 'pending',
                'escrow_data' => json_encode($result['data'])
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Escrow transaction created successfully',
                'data' => [
                    'escrow_id' => $escrowTransaction->id,
                    'payment_url' => $result['data']['payment_url'] ?? null,
                    'status' => $escrowTransaction->status
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Create Escrow Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to create escrow transaction'
            ], 500);
        }
    }

// EscrowController.php
public function handleWebhook(Request $request)
{
    // Verify signature
    $signature = hash_hmac('sha256', $request->getContent(), config('escrow.webhook_secret'));

    if (!hash_equals($signature, $request->header('X-Escrow-Signature'))) {
        abort(401);
    }

    // Handle events
    switch ($request->event_type) {
        case 'transaction_completed':
            // Update order status
            break;
        case 'transaction_cancelled':
            // Handle cancellation
            break;
    }

    return response()->json(['status' => 'success']);
}

    /**
     * Release funds to freelancer
     */
    public function releaseFunds(Request $request, $escrowId)
    {
        try {
            $escrowTransaction = EscrowTransaction::findOrFail($escrowId);

            // Verify that the current user is the client
            if (auth()->id() !== $escrowTransaction->client_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            if ($escrowTransaction->status !== 'funded') {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction is not in funded state'
                ], 400);
            }

            $result = $this->escrowService->releaseFunds($escrowTransaction->escrow_transaction_id);

            if ($result['success']) {
                $escrowTransaction->update(['status' => 'released']);

                return response()->json([
                    'success' => true,
                    'message' => 'Funds released successfully'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['error']
            ], 400);

        } catch (\Exception $e) {
            \Log::error('Release Funds Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to release funds'
            ], 500);
        }
    }

    /**
     * Get escrow transaction status
     */
    public function getEscrowStatus($projectId)
    {
        try {
            $escrowTransaction = EscrowTransaction::where('project_id', $projectId)->first();

            if (!$escrowTransaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'No escrow found for this project'
                ], 404);
            }

            // Get latest status from escrow API
            $result = $this->escrowService->getTransaction($escrowTransaction->escrow_transaction_id);

            if ($result['success']) {
                // Update local status if different
                $apiStatus = $result['data']['status'];
                if ($escrowTransaction->status !== $apiStatus) {
                    $escrowTransaction->update(['status' => $apiStatus]);
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $escrowTransaction->id,
                    'amount' => $escrowTransaction->amount,
                    'status' => $escrowTransaction->status,
                    'created_at' => $escrowTransaction->created_at
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Get Escrow Status Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to get escrow status'
            ], 500);
        }
    }
}
