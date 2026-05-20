<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Order;
use App\Models\Transaction;

class EarningController extends Controller
{
    /**
     * Get earnings summary
     */
    public function summary(Request $request)
    {
        $user = Auth::user();

        // Calculate total gross earnings from completed orders
        $grossEarnings = DB::table('orders')
            ->where('seller_id', $user->id)
            ->where('status', 'Completed')
            ->sum('price');

        // Calculate net earnings after commissions
        $netEarnings = $this->calculateNetEarnings($user->id);

        return response()->json([
            'referral_earning' => $user->referral_earning ?? 0,
            'balance' => $user->wallet_balance ?? 0,
            'total_sales' => $this->getTotalSales($user->id),
            'gross_earnings' => $grossEarnings,
            'net_earnings' => $netEarnings
        ]);
    }

    /**
     * Get monthly earnings data
     */
    public function monthly(Request $request)
    {
        $user = Auth::user();
        $months = $this->getLast12Months();

        // Get gross earnings per month
        $grossResults = DB::table('orders')
            ->select(
                DB::raw('MONTHNAME(created_at) as month'),
                DB::raw('YEAR(created_at) as year'),
                DB::raw('MONTH(created_at) as month_number'),
                DB::raw('SUM(price) as gross_earnings')
            )
            ->where('seller_id', $user->id)
            ->where('status', 'Completed')
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('year', 'month', 'month_number')
            ->orderBy('year')
            ->orderBy('month_number')
            ->get();

        // Get net earnings per month
        $netResults = DB::table('orders')
            ->select(
                DB::raw('MONTHNAME(created_at) as month'),
                DB::raw('YEAR(created_at) as year'),
                DB::raw('MONTH(created_at) as month_number'),
                DB::raw('SUM(
                    CASE
                        WHEN bd_id IS NOT NULL THEN price * 0.85
                        ELSE price * 0.90
                    END
                ) as net_earnings')
            )
            ->where('seller_id', $user->id)
            ->where('status', 'Completed')
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('year', 'month', 'month_number')
            ->orderBy('year')
            ->orderBy('month_number')
            ->get();

        $monthlyData = [];

        foreach ($months as $month) {
            $grossFound = $grossResults->firstWhere('month', $month['name']);
            $netFound = $netResults->firstWhere('month', $month['name']);

            $monthlyData[] = [
                'month' => substr($month['name'], 0, 3),
                'gross_earnings' => $grossFound ? (float) $grossFound->gross_earnings : 0,
                'net_earnings' => $netFound ? (float) $netFound->net_earnings : 0
            ];
        }

        return response()->json($monthlyData);
    }

    /**
     * Calculate net earnings after commissions
     */
    private function calculateNetEarnings($userId)
    {
        return DB::table('orders')
            ->selectRaw('
                SUM(
                    CASE
                        WHEN bd_id IS NOT NULL THEN price * 0.85
                        ELSE price * 0.90
                    END
                ) as net_earnings
            ')
            ->where('seller_id', $userId)
            ->where('status', 'Completed')
            ->value('net_earnings') ?? 0;
    }

    /**
     * Get total sales count
     */
    private function getTotalSales($userId)
    {
        return Order::where('seller_id', $userId)
            ->where('status', 'Completed')
            ->count();
    }

    /**
     * Get last 12 months with names
     */
    private function getLast12Months()
    {
        $months = [];
        $now = Carbon::now();

        for ($i = 0; $i < 12; $i++) {
            $date = $now->copy()->subMonths($i);
            $months[] = [
                'name' => $date->format('F'),
                'year' => $date->format('Y'),
                'month' => $date->format('m')
            ];
        }

        return array_reverse($months);
    }
}
