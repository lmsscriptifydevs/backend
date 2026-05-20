<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\EscrowTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    /**
     * Handle escrow webhooks
     */
    public function handleEscrowWebhook(Request $request)
    {
        try {
            $payload = $request->all();
            Log::info('Escrow Webhook Received:', $payload);

            // Verify webhook signature if provided by escrow service
            if (!$this->verifyWebhookSignature($request)) {
                return response()->json(['error' => 'Invalid signature'], 401);
            }

            $transactionId = $payload['transaction_id'] ?? null;
            $status = $payload['status'] ?? null;
            $eventType = $payload['event_type'] ?? null;

            if (!$transactionId || !$status) {
                return response()->json(['error' => 'Missing required fields'], 400);
            }

            // Find local transaction
            $escrowTransaction = EscrowTransaction::where('escrow_transaction_id', $transactionId)->first();

            if (!$escrowTransaction) {
                Log::warning('Webhook for unknown transaction: ' . $transactionId);
                return response()->json(['error' => 'Transaction not found'], 404);
            }

            // Update transaction status
            $escrowTransaction->update([
                'status' => $status,
                'webhook_data' => json_encode($payload)
            ]);

            // Handle specific events
            switch ($eventType) {
                case 'transaction.funded':
                    $this->handleTransactionFunded($escrowTransaction);
                    break;
                case 'transaction.released':
                    $this->handleTransactionReleased($escrowTransaction);
                    break;
                case 'transaction.cancelled':
                    $this->handleTransactionCancelled($escrowTransaction);
                    break;
            }

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('Webhook Error: ' . $e->getMessage());
            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    private function verifyWebhookSignature(Request $request)
    {
        // Implement signature verification based on escrow service requirements
        // This is a placeholder - check your escrow service documentation
        return true;
    }

    private function handleTransactionFunded(EscrowTransaction $transaction)
    {
        // Send notification to freelancer that funds are secured
        // Update project status, etc.
        Log::info('Transaction funded: ' . $transaction->id);
    }

    private function handleTransactionReleased(EscrowTransaction $transaction)
    {
        // Send notification to freelancer about payment
        // Update project status to completed, etc.
        Log::info('Transaction released: ' . $transaction->id);
    }

    private function handleTransactionCancelled(EscrowTransaction $transaction)
    {
        // Handle cancellation/refund logic
        Log::info('Transaction cancelled: ' . $transaction->id);
    }
}
