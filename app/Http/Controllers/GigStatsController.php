<?php

namespace App\Http\Controllers;

use App\Models\Gig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;


class GigStatsController extends Controller
{
    /**
     * 1. Clicks Record Karna
     */
    public function trackClick(Request $request)
    {
        $request->validate([
            'gig_id' => 'required|exists:gigs,id'
        ]);

        try {
            // Seedha database mein increment kar do (Super Fast)
            Gig::where('id', $request->gig_id)->increment('total_clicks');

            return response()->json([
                'status' => true,
                'message' => 'Click tracked successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error tracking click: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Server Error'], 500);
        }
    }

    /**
     * 2. Impressions & Reach Record Karna (Bulk array)
     */
    public function trackImpressions(Request $request)
    {
        // Frontend se gig_ids ka array aayega
        $request->validate([
            'gig_ids' => 'required|array',
            'gig_ids.*' => 'exists:gigs,id'
        ]);

        try {
            $ip = $request->ip();
            $userId = auth('sanctum')->id(); // Agar user logged in hai toh ID lay ga
            $today = now()->toDateString(); // Aaj ki date (e.g. 2024-05-15)

            // Database transaction taake data safely save ho
            DB::transaction(function () use ($request, $ip, $userId, $today) {
                foreach ($request->gig_ids as $gigId) {
                    
                    // Har baar jab gig show hogi, impression +1 hoga
                    Gig::where('id', $gigId)->increment('total_impressions');

                    // Reach check: Kya is user/IP ne aaj ye gig dekhi hai?
                    $alreadyViewed = DB::table('gig_views')
                        ->where('gig_id', $gigId)
                        ->where('view_date', $today)
                        ->where(function($query) use ($userId, $ip) {
                            if ($userId) {
                                $query->where('user_id', $userId);
                            } else {
                                $query->where('ip_address', $ip);
                            }
                        })->exists();

                    // Agar nahi dekhi (Pehli baar dekhi hai aaj), toh Reach +1 karo
                    if (!$alreadyViewed) {
                        DB::table('gig_views')->insert([
                            'gig_id' => $gigId,
                            'user_id' => $userId,
                            'ip_address' => $ip,
                            'view_date' => $today,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        
                        Gig::where('id', $gigId)->increment('total_reach');
                    }
                }
            });

            return response()->json([
                'status' => true,
                'message' => 'Impressions and Reach tracked successfully'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error tracking impressions: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Server Error'], 500);
        }
    }

    /**
     * 3. Likes Toggle Karna (Like / Unlike)
     */
    public function toggleLike(Request $request)
    {
        $request->validate([
            'gig_id' => 'required|exists:gigs,id',
            'action' => 'required|in:like,unlike'
        ]);

        try {
            $gigId = $request->gig_id;
            $ip = $request->ip();
            $userId = auth('sanctum')->id();
            
            $gig = Gig::findOrFail($gigId);

            if ($request->action === 'like') {
                // Check if already liked
                $exists = DB::table('gig_likes')
                    ->where('gig_id', $gigId)
                    ->where(function($query) use ($userId, $ip) {
                        if ($userId) {
                            $query->where('user_id', $userId);
                        } else {
                            $query->where('ip_address', $ip);
                        }
                    })->exists();

                if (!$exists) {
                    DB::table('gig_likes')->insert([
                        'gig_id' => $gigId,
                        'user_id' => $userId,
                        'ip_address' => $ip,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $gig->increment('total_likes');
                }
            } else {
                // Unlike action
                $query = DB::table('gig_likes')->where('gig_id', $gigId);
                
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('ip_address', $ip);
                }
                
                $deleted = $query->delete();
                
                if ($deleted && $gig->total_likes > 0) {
                    $gig->decrement('total_likes');
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Like status updated',
                'total_likes' => $gig->fresh()->total_likes
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error toggling like: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Server Error'], 500);
        }
    }
    public function getGigStats(Request $request)
{
    $request->validate([
        'gig_id' => 'required|integer|exists:gigs,id'
    ]);

    try {
        $gigId = $request->gig_id;

        // 1. Gig Basics
        $gigStats = Gig::select('id', 'title', 'total_clicks', 'total_impressions', 'total_reach', 'total_likes', 'status')
            ->where('id', $gigId)
            ->first();

        // 2. Summary Stats
        $ratingStats = DB::table('ratings')
            ->where('gig_id', $gigId)
            ->selectRaw('COUNT(id) as total_reviews, IFNULL(ROUND(AVG(ratings), 1), 0) as average_rating')
            ->first();

        $completedOrdersCount = DB::table('orders')
            ->where('gig_id', $gigId)
            ->whereRaw('LOWER(status) = ?', ['completed'])
            ->count();

        // ---------------------------------------------------------
        // GRAPH LOGIC: Last 30 Days Continuity
        // ---------------------------------------------------------
        $labels = [];
        $viewsData = [];
        $likesData = [];
        $ordersData = [];

        // Database se data uthana
        $views = DB::table('gig_views')->where('gig_id', $gigId)
            ->where('view_date', '>=', now()->subDays(30))
            ->selectRaw('DATE(view_date) as date, COUNT(*) as count')->groupBy('date')->pluck('count', 'date');

        $likes = DB::table('gig_likes')->where('gig_id', $gigId)
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')->groupBy('date')->pluck('count', 'date');

        $orders = DB::table('orders')->where('gig_id', $gigId)
            ->whereRaw('LOWER(status) = ?', ['completed'])
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')->groupBy('date')->pluck('count', 'date');

        // 30 dino ka loop chalana taake gaps fill ho jayein (0 ke sath)
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $labels[] = Carbon::now()->subDays($i)->format('d M'); // Labels like "11 Apr"
            
            $viewsData[]  = $views->get($date, 0);
            $likesData[]  = $likes->get($date, 0);
            $ordersData[] = $orders->get($date, 0);
        }

        return response()->json([
            'status' => true,
            'message' => 'Gig full analytics retrieved successfully',
            'data' => [
                'overview' => [
                    'gig_info' => $gigStats,
                    'total_completed_orders' => $completedOrdersCount,
                    'average_rating' => (float) $ratingStats->average_rating,
                    'total_reviews' => $ratingStats->total_reviews,
                ],
                // Yeh section graph ke liye perfect hai
                'charts' => [
                    'labels' => $labels, // X-Axis (Dates)
                    'datasets' => [
                        [
                            'label' => 'Views',
                            'data'  => $viewsData,
                            'color' => '#3b82f6' // Blue
                        ],
                        [
                            'label' => 'Likes',
                            'data'  => $likesData,
                            'color' => '#ef4444' // Red
                        ],
                        [
                            'label' => 'Orders',
                            'data'  => $ordersData,
                            'color' => '#10b981' // Green
                        ]
                    ]
                ]
            ]
        ], 200);

    } catch (\Exception $e) {
        Log::error('Error fetching gig full stats: ' . $e->getMessage());
        return response()->json([
            'status' => false, 
            'message' => 'Server Error'
        ], 500);
    }
}
}