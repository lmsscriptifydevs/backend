<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Offer;
use App\Models\Users;
use App\Notifications\MyNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class OrderService
{
    /**
     * Validate allowed order status transitions.
     */
    public static function isValidStatusTransition($fromStatus, $toStatus)
    {
        $allowedTransitions = [
            'pending_acceptance' => ['active', 'cancelled'],
            'active' => ['expert_assigned', 'project_started', 'cancelled'],
            'expert_assigned' => ['project_started', 'submitted_to_bd', 'delivered', 'cancelled'],
            'project_started' => ['in_progress', 'submitted_to_bd', 'delivered', 'cancelled'],
            'in_progress' => ['submitted_to_bd', 'delivered', 'cancelled'],
            'submitted_to_bd' => ['delivered', 'revision_requested', 'cancelled'],
            'delivered' => ['completed', 'revision_requested', 'disputed', 'bd_revision_requested'],
            'revision_requested' => ['in_progress', 'submitted_to_bd', 'cancelled'],
            'bd_revision_requested' => ['submitted_to_bd', 'delivered', 'cancelled', 'seller_revision_requested'],
            'seller_revision_requested' => ['submitted_to_bd', 'delivered', 'cancelled'],
            'awaiting_files' => ['submitted_to_bd', 'delivered', 'cancelled'],
        ];

        return in_array($toStatus, $allowedTransitions[$fromStatus] ?? []);
    }

    /**
     * Get allowed statuses for order submission
     */
    public static function getAllowedSubmissionStatuses()
    {
        return [
            'expert_assigned',
            'Project Started',
            'active',
            'In Revision',
            'bd_revision_requested',
            'seller_revision_requested',
            'in_progress',
            'work_started',
            'revision_requested',
            'project_started',
            'awaiting_files',
        ];
    }

    /**
     * Check if order can be submitted
     */
    public static function canSubmitOrder(Order $order)
    {
        $allowedStatuses = self::getAllowedSubmissionStatuses();
        $currentStatus = $order->status;

        $canSubmit = in_array($currentStatus, $allowedStatuses);

        return [
            'can_submit' => $canSubmit,
            'current_status' => $currentStatus,
            'reason' => $canSubmit ? 'Ready for submission' : self::getSubmissionBlockReason($currentStatus),
            'allowed_statuses' => $allowedStatuses
        ];
    }

    /**
     * Get reason why submission is blocked
     */
    private static function getSubmissionBlockReason($status)
    {
        $reasons = [
            'pending_acceptance' => 'Order cannot be submitted until payment is verified',
            'cancelled' => 'Order was cancelled and cannot be submitted',
            'Delivered' => 'Order is already delivered to client',
            'submitted_to_bd' => 'Order is already submitted to BD for review',
            'Completed' => 'Order is completed and cannot be modified',
            'Disputed' => 'Order is in dispute - contact admin',
            'awaiting_files' => 'Order is waiting for file uploads',
        ];

        return $reasons[$status] ?? "Order cannot be submitted in current status: {$status}";
    }

    /**
     * Log order status changes.
     */
    private function logStatusChange($order, $oldStatus, $newStatus, $actionBy)
    {
        Log::info('Order status changed', [
            'order_id' => $order->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'action_by' => $actionBy,
            'timestamp' => now(),
            'offer_id' => $order->offer_id
        ]);
    }

    /**
     * Handle order submission (with or without files).
     */
    public function submitOrder(Users $user, array $data)
    {
        Log::info('Submitting order', [
            'seller_id' => $user->id,
            'data' => $data
        ]);

        $offer = Offer::findOrFail($data['offer_id']);
        $order = Order::where('offer_id', $offer->id)->firstOrFail();

        // Verify seller
              // Verify seller (expert = seller; int comparison fixes string vs int mismatch)
        $sellerId = (int) ($order->seller_id ?? 0);
        $expertId = (int) ($order->expert_id ?? 0);
        $userId = (int) $user->id;
        $isAllowed = ($sellerId > 0 && $sellerId === $userId)
            || ($expertId > 0 && $expertId === $userId);
        if (!$isAllowed) {
            throw new Exception('Only the seller can submit this order.');
        }

        // Check if order can be submitted
        $submissionCheck = self::canSubmitOrder($order);
        if (!$submissionCheck['can_submit']) {
            throw new Exception($submissionCheck['reason']);
        }

        // Update delivery message
        $order->delivery_message = $data['delivery_message'] ?? null;

        $oldStatus = $order->status;

        // If files will be uploaded later, set status to AWAITING_FILES
        // Otherwise, complete the submission immediately
        if (!empty($data['has_files']) && $data['has_files'] == '1') {
            $order->status = Order::STATUS_AWAITING_FILES;
            Log::info('Order set to awaiting files', ['order_id' => $order->id]);
        } else {
            // No files, complete submission immediately
            $this->finalizeOrderSubmission($order);
        }

        $order->save();
        $this->logStatusChange($order, $oldStatus, $order->status, $user->id);

        Log::info('Order submitted successfully', [
            'order_id' => $order->id,
            'new_status' => $order->status
        ]);

        return $order;
    }

    /**
     * Finalize order submission based on BD involvement
     */
    private function finalizeOrderSubmission(Order $order)
    {
        if ($order->bd_id && $order->bd_id !== $order->seller_id) {
            // Has BD - submit to BD for review
            $order->status = Order::STATUS_SUBMITTED_TO_BD;
            $order->submitted_to_bd_at = now();
            $this->notifyBD($order);
            Log::info('Order submitted to BD', ['order_id' => $order->id]);
        } else {
            // No BD - deliver directly to client
            $order->status = Order::STATUS_DELIVERED_TO_CLIENT;
            $order->delivered_at = now();
            $this->notifyClient($order);
            Log::info('Order delivered to client', ['order_id' => $order->id]);
        }

        $this->updateOfferStatus($order);
    }

    /**
     * When files are fully uploaded, move order forward
     */
    public function markFilesUploaded(Order $order)
    {
        if ($order->status !== Order::STATUS_AWAITING_FILES) {
            throw new Exception('Files cannot be uploaded in the current order state.');
        }

        $this->finalizeOrderSubmission($order);
        $order->save();

        Log::info('Files marked as uploaded and order finalized', ['order_id' => $order->id]);
    }

    /**
     * Handles chunked uploads.
     */
    public function handleChunkUpload(array $validated, $user)
    {
        Log::info('handleChunkUpload called', [
            'offer_id' => $validated['offer_id'],
            'chunk_index' => $validated['chunk_index'],
            'total_chunks' => $validated['total_chunks']
        ]);

        $offer = Offer::find($validated['offer_id']);
        if (!$offer) {
            throw new Exception('Offer not found');
        }

        $order = Order::where('offer_id', $validated['offer_id'])->first();
        if (!$order) {
            throw new Exception('Order not found');
        }

       // ✅ FIX: Manual integer casting taake String vs Integer ka masla khatam ho jaye
$authUserId = (int) $user->id;
$offerOwnerId = (int) ($offer->user_id ?? 0);
$orderSellerId = (int) ($order->seller_id ?? 0);
$orderExpertId = (int) ($order->expert_id ?? 0); // Agar expert_id use ho rahi hai

$isAllowed = ($authUserId === $offerOwnerId) || 
             ($authUserId === $orderSellerId) || 
             ($authUserId === $orderExpertId);

if (!$isAllowed) {
    Log::warning('Permission denied for chunk upload', [
        'auth_user' => $authUserId,
        'order_seller' => $orderSellerId,
        'offer_owner' => $offerOwnerId
    ]);
    throw new Exception('Permission denied');
}

        // Store chunk
        $tempDir = $this->storeChunk($validated);

        // Check if all chunks are uploaded
        if ($this->areAllChunksUploaded($tempDir, $validated['total_chunks'])) {
            return $this->mergeChunks($tempDir, $validated, $order);
        }

        $uploadedChunks = count(Storage::files($tempDir));

        return [
            'status' => true,
            'message' => 'Chunk uploaded successfully',
            'progress' => [
                'uploaded_chunks' => $uploadedChunks,
                'total_chunks' => $validated['total_chunks'],
                'percentage' => round(($uploadedChunks / $validated['total_chunks']) * 100, 2)
            ]
        ];
    }

    /**
     * Store each uploaded chunk.
     */
    protected function storeChunk(array $validated)
    {
        $fileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $validated['file_name']);
        $tempDir = "chunks/{$validated['offer_id']}/{$fileName}";

        if (!Storage::exists($tempDir)) {
            Storage::makeDirectory($tempDir);
        }

        $chunkFile = "{$tempDir}/chunk_{$validated['chunk_index']}";
        Storage::put($chunkFile, file_get_contents($validated['chunk']->getPathname()));

        Log::info('Chunk uploaded', [
            'offer_id' => $validated['offer_id'],
            'file_name' => $fileName,
            'chunk_index' => $validated['chunk_index'],
            'total_chunks' => $validated['total_chunks']
        ]);

        return $tempDir;
    }

    /**
     * Check if all chunks have been uploaded.
     */
    protected function areAllChunksUploaded($tempDir, $totalChunks)
    {
        $uploadedChunks = count(Storage::files($tempDir));
        Log::info('Checking all chunks uploaded', [
            'dir' => $tempDir,
            'uploaded' => $uploadedChunks,
            'total_chunks' => $totalChunks
        ]);

        return $uploadedChunks === (int) $totalChunks;
    }

    /**
     * Merge all uploaded chunks and update order status.
     */
    protected function mergeChunks($tempDir, $validated, $order)
    {
        Log::info('Merging chunks', [
            'offer_id' => $validated['offer_id'],
            'file_name' => $validated['file_name'],
            'total_chunks' => $validated['total_chunks']
        ]);

        $finalDir = "public/order-deliveries";
        if (!Storage::exists($finalDir)) {
            Storage::makeDirectory($finalDir);
        }

        $finalPath = "{$finalDir}/{$validated['offer_id']}_" . time() . "_{$validated['file_name']}";
        $output = Storage::path($finalPath);

        $outStream = fopen($output, 'wb');
        if (!$outStream) {
            throw new Exception("Cannot create final file");
        }

        for ($i = 0; $i < $validated['total_chunks']; $i++) {
            $chunkPath = Storage::path("{$tempDir}/chunk_{$i}");
            if (!file_exists($chunkPath)) {
                fclose($outStream);
                throw new Exception("Missing chunk {$i}");
            }

            $in = fopen($chunkPath, 'rb');
            stream_copy_to_stream($in, $outStream);
            fclose($in);
        }

        fclose($outStream);
        Storage::deleteDirectory($tempDir); // Cleanup

        // Attach file info to order
        $attachments = $order->delivery_attachments ?? [];
        $attachments[] = [
            'name' => $validated['file_name'],
            'path' => str_replace('public/', '', $finalPath),
            'size' => filesize($output),
            'uploaded_at' => now()->toISOString(),
        ];

        $order->delivery_attachments = $attachments;
        $order->save();

        // If order was awaiting files, mark as completed
        if ($order->status === Order::STATUS_AWAITING_FILES) {
            $this->markFilesUploaded($order);
        }

        Log::info('File uploaded and merged successfully', [
            'order_id' => $order->id,
            'final_path' => $finalPath
        ]);

        return [
            'status' => true,
            'message' => 'File uploaded and merged successfully',
            'file_info' => [
                'name' => $validated['file_name'],
                'size' => filesize($output),
                'chunks_processed' => $validated['total_chunks']
            ]
        ];
    }

    /**
     * Notify BD about submission
     */
    private function notifyBD(Order $order)
    {
        try {
            $bd = Users::find($order->bd_id);
            if ($bd) {
                Notification::send($bd, new MyNotification([
                    'from_name' => $order->seller->username ?? 'System',
                    'to_email' => $bd->email,
                    'to_name' => $bd->fname . ' ' . $bd->lname,
                    'email_type' => 'order_submitted_to_bd',
                    'order_id' => $order->id,
                    'message' => "🔁 Expert submitted revised work for Order #{$order->id} for your review.",
                    'link' => url("/orders/{$order->id}"),
                    'action_url' => "/orders/" . $order->id,
                ]));
                Log::info('BD notified about order submission', ['bd_id' => $bd->id, 'order_id' => $order->id]);
            }
        } catch (Exception $e) {
            Log::error('Failed to notify BD', ['error' => $e->getMessage(), 'order_id' => $order->id]);
        }
    }

    /**
     * Notify client about delivery
     */
    private function notifyClient(Order $order)
    {
        try {
            $client = Users::find($order->client_id);
            if ($client) {
                Notification::send($client, new MyNotification([
                    'from_name' => $order->seller->username ?? 'System',
                    'to_email' => $client->email,
                    'to_name' => $client->fname . ' ' . $client->lname,
                    'email_type' => 'order_delivered',
                    'order_id' => $order->id,
                    'message' => 'Your order has been delivered',
                    'link' => url("/orders/{$order->id}"),
                ]));
                Log::info('Client notified about order delivery', ['client_id' => $client->id, 'order_id' => $order->id]);
            }
        } catch (Exception $e) {
            Log::error('Failed to notify client', ['error' => $e->getMessage(), 'order_id' => $order->id]);
        }
    }

    /**
     * Notify seller to upload files
     */
    private function notifySellerToUploadFiles(Order $order)
    {
        try {
            $seller = Users::find($order->seller_id);
            if ($seller) {
                Notification::send($seller, new MyNotification([
                    'from_name' => 'System',
                    'to_email' => $seller->email,
                    'to_name' => $seller->fname . ' ' . $seller->lname,
                    'email_type' => 'awaiting_files',
                    'order_id' => $order->id,
                    'message' => 'Please upload files for your order submission',
                    'link' => url("/orders/{$order->id}/upload"),
                ]));
                Log::info('Seller notified to upload files', ['seller_id' => $seller->id, 'order_id' => $order->id]);
            }
        } catch (Exception $e) {
            Log::error('Failed to notify seller about file upload', ['error' => $e->getMessage(), 'order_id' => $order->id]);
        }
    }

    /**
     * Update offer status to match order status
     */
    private function updateOfferStatus(Order $order)
    {
        try {
            $offer = Offer::find($order->offer_id);
            if ($offer) {
                $oldOfferStatus = $offer->status;
                $offer->status = $order->status;
                $offer->save();
                Log::info('Offer status updated', [
                    'offer_id' => $offer->id,
                    'old_status' => $oldOfferStatus,
                    'new_status' => $offer->status
                ]);
            }
        } catch (Exception $e) {
            Log::error('Failed to update offer status', ['error' => $e->getMessage(), 'order_id' => $order->id]);
        }
    }
}
