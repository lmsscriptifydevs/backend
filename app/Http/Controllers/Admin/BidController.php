<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;

use App\Models\Bid;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BidController extends Controller
{
    /**
     * Get all bid payments with user information
     */
    public function index(Request $request)
    {
        try {
            $bidPayments = Bid::with('user')
                ->whereNotNull('receipt_path')
                ->where('status', 'pending_verification')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'bidPayments' => $bidPayments,
                'total' => $bidPayments->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching bid payments: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch bid payments'
            ], 500);
        }
    }

    /**
     * Approve a bid payment
     */
    public function approve($id)
    {
        DB::beginTransaction();
        try {
            $bid = Bid::find($id);

            if (!$bid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bid payment not found'
                ], 404);
            }

            if ($bid->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Bid payment is not pending approval'
                ], 400);
            }

            // Update bid status
            $bid->status = 'approved';
            $bid->save();

            // If it's an earn type, add bids to user's balance
            if ($bid->type === 'earn') {
                $user = Users::find($bid->user_id);
                if ($user) {
                    $user->bids += $bid->amount;
                    $user->save();
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Bid payment approved successfully',
                'bid' => $bid
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error approving bid payment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve bid payment'
            ], 500);
        }
    }

    /**
     * Reject a bid payment
     */
    public function reject($id)
    {
        DB::beginTransaction();
        try {
            $bid = Bid::find($id);

            if (!$bid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bid payment not found'
                ], 404);
            }

            if ($bid->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Bid payment is not pending approval'
                ], 400);
            }

            // Update bid status to rejected
            $bid->status = 'rejected';
            $bid->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Bid payment rejected successfully',
                'bid' => $bid
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error rejecting bid payment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject bid payment'
            ], 500);
        }
    }
}
