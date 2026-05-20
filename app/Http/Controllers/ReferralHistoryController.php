<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Users; // Aapke DB structure ke mutabiq model ka naam 'Users' hai
use Illuminate\Support\Facades\Log;

class ReferralHistoryController extends Controller
{
    /**
     * Get Referral History for Logged-in User
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
            }

            // Un tamam users ko nikalna jinka 'reffered_by' is logged-in user ki ID hai
            $referrals = Users::where('reffered_by', $user->id)
                ->select('id', 'fname', 'lname', 'email', 'image', 'created_at')
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            // Summary data
            $summary = [
                'total_referrals' => $referrals->total(), // Kitne log joray
                'total_bids_earned' => $referrals->total() * 50, // Har direct referral pe 50 bids
                'referral_code' => $user->referral_code // User ka apna code
            ];

            return response()->json([
                'status' => true,
                'message' => 'Referral history fetched successfully',
                'summary' => $summary,
                'data' => $referrals
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching referrals: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch referrals: ' . $e->getMessage()
            ], 500);
        }
    }
}