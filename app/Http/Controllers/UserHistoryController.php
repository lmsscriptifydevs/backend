<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserHistoryController extends Controller
{
    public function index(Request $request)
    {
        // Logged-in user object aur ID get karna
        $user = $request->user();
        $userId = $user->id; 

        // --- STATS CALCULATIONS ---

        // 1. Available Balance (User table se direct)
        $availableBalance = $user->wallet_balance ?? 0;

        // 2. Grand Total Earned 
        $totalEarned = DB::table('transactions')
            ->where('user_id', $userId)
            ->whereIn('type', ['bd_commission', 'credit', 'earn', 'deposit', 'payout']) 
            ->sum('amount');

        // 3. Total Withdrawn
        $totalWithdrawn = DB::table('withdrawal_requests')
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->sum('amount');

        // 4. Total Spent (Ab yeh bhi direct transactions table se aa jayega!)
        $totalSpent = DB::table('transactions')
            ->where('user_id', $userId)
            ->where('type', 'spend')
            ->sum('amount');

        // --- HISTORY FETCHING (Ab UNION ki zaroorat nahi!) ---
        $history = DB::table('transactions')
            ->where('user_id', $userId)
            ->select(
                'id',
                'amount as price',
                'type as status', 
                'description as title',
                DB::raw("'transaction' as activity_type"),
                'created_at'
            )
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // JSON Response return karna (Stats ke sath)
        return response()->json([
            'success' => true,
            'message' => 'User transactions fetched successfully.',
            'stats' => [
                'available_balance' => $availableBalance,
                'total_earned' => $totalEarned,
                'total_withdrawn' => $totalWithdrawn,
                'total_spent' => $totalSpent
            ],
            'data' => $history
        ], 200);
    }
}