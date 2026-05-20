<?php

namespace App\Http\Controllers;

use App\Models\LoginDetail;
use App\Models\PasswordReset;
use App\Models\Portfolio;
use App\Models\Skill;
use App\Models\Users;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpKernel\Profiler\Profile;
use App\Models\Offer;
use App\Models\Order;
use App\Models\BuyerRequest;
use App\Models\Bid;
use App\Models\Gig;
use App\Models\Rating;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;


class UserController extends Controller
{
    //

    function profile(Request $request)
    {
        $request->validate([
            "device_token" => "required"
        ]);
        $user = auth()->user();
        $referralList = Users::where('reffered_by', $user->id)->get();
        $agent = LoginDetail::where('email', $user->email)->where('device_token', '!=', $request->device_token)->get();
        return response(['status' => true, 'message' => 'user profile', 'data' => $user, 'agent' => $agent, 'referralList' => $referralList], 200);
    }
function updateProfile(Request $request)
    {
        // get Bearer token
        $authorizationHeader = $request->header('Authorization');
        if ($authorizationHeader && Str::startsWith($authorizationHeader, 'Bearer ')) {
            $bearerToken = Str::substr($authorizationHeader, 7);
        }

        // 1. Data ko get karein (image aur password ke ilawa)
        $updateData = $request->except(['image', 'password']);

        // 2. FILTER: Agar kisi field ke naam mein '/' (slash) hai (jaise 'api/update-profile'), toh use hata dein.
        foreach ($updateData as $key => $value) {
            if (str_contains($key, '/')) {
                unset($updateData[$key]);
            }
        }

        // 3. Ab saaf shuda data ko safely database mein update karein
        Users::where('id', auth()->user()->id)->update($updateData);
        
        // Image upload and FULL URL save logic
        if ($request->hasFile('image')) {
            $user = auth()->user();
            
            // Generate random name for the image
            $imageName = rand(9, 99999) . time() . '.' . $request->image->extension();
            
            // ⚠️ FIX YAHAN HAI: public_path ki bajaye base_path use kiya hai taake seedha root ke uploads folder mein jaye
            $request->image->move(base_path('uploads/user'), $imageName);
            
            // Full URL Save karna
            $fullImageUrl = 'https://portal.grapetask.co/uploads/user/' . $imageName;
            
            $user->image = $fullImageUrl;
            $user->save();
        }

        // Fetch updated user data to return in response
        $user = Users::where('id', auth()->user()->id)->first();
        
        return response([
            'status' => true,
            'message' => 'Profile successfully updated',
            'data' => $user
        ], 200);
    }
    function changePassword(Request $request)
    {
        $request->validate([
            "password" => "required",
            "newPassword" => "required | min:8",
            "confirmPassword" => "required|same:newPassword",
        ]);
        $user = auth()->user();
        if (!Hash::check($request->password, $user->password)) {
            return response(['status' => false, 'message' => 'Invalid password. Please try correct password'], 403);
        }
        $user->password = Hash::make($request->newPassword);
        $user->update();
        return response(['status' => true, 'message' => 'password change successfully'], 200);
    }
    function sendOtp()
    {
        $user = auth()->user();
        PasswordReset::where('email', $user->email)->delete();
        $token = rand(111111, 999999);
        PasswordReset::insert([
            'email' => $user->email,
            'token' => $token,
        ]);
        Mail::send('mails.forgot-password', ['user' => $user, 'token' => $token], function ($m) use ($user, $token) {
            $m->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
            $m->to($user->email, $user->name)->subject('Email Varificaion Code');
        });
        return ['status' => true, 'message' => 'OTP has been sent on your Email please check your inbox, also check spam list'];
    }
    function verifyOtp(Request $request)
    {
        requestValidate($request, [
            "token" => "required"
        ]);

        $token = PasswordReset::where('token', $request->token)->first();
        if ($token) {
            Users::where('email', $token->email)->update([
                'email_verify' => 1
            ]);
            PasswordReset::where('token', $token->token)->delete();
            $user = Users::where('email', $token->email)->first();
            return response(['status' => true, 'message' => 'email verify successfully', 'data' => $user], 200);
        } else {
            return response(['status' => false, 'message' => 'Invalid OTP'], 403);
        }

        return response(['status' => false, 'message' => 'invalid OTP'], 403);
    }
    public function loginDetail()
    {
        $loginDetail = LoginDetail::where('email', auth()->user()->email)->get();
        return response(['status' => true, 'message' => 'login devices detail', 'loginDetail' => $loginDetail], 200);
    }
    function agentLogout(Request $request)
    {
        $request->validate([
            "device_token" => "required"
        ]);
        PersonalAccessToken::where('name', $request->device_token)->delete();
        LoginDetail::where('device_token', $request->device_token)->delete();
        return response(['status' => true, 'message' => 'device logout successfully'], 200);
    }

    public function skill(Request $request)
    {
        // dd($request->data);
        $auth = auth()->user();
        Skill::where('user_id', $auth->id)->delete();
        $data = [];

        foreach ($request->skill as  $value) {
            array_push($data, ['user_id' => $auth->id, 'skill' => $value, "created_at" => Carbon::now(), "updated_at" => Carbon::now()]);
        }
        Skill::insert($data);
        $skill = Skill::where('user_id', $auth->id)->get();
        return response(['status' => true, 'message' => 'Skill Updated', 'data' => $skill], 200);
    }

    public function listSkill()
    {
        $auth = auth()->user();
        $skill = Skill::where('user_id', $auth->id)->get();
        return response(['status' => true, 'message' => 'Skill Updated', 'data' => $skill], 200);
    }

    public function portfolioCreate(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'cv' => 'required',
        ]);

        $auth = auth()->user();

        // Find the existing portfolio record for the user
        $existingPortfolio = Portfolio::where('user_id', $auth->id)->first();

        if ($existingPortfolio) {
            // Delete the existing record
            $existingPortfolio->delete();
        }

        if ($request->file('cv')->isValid()) {
            $cvFile = $request->file('cv');
            $originalName = $cvFile->getClientOriginalName(); // Get the original name of the file
            $cvPath = $cvFile->store('cv_files', 'public');

            $data = Portfolio::create([
                'user_id' => $request->user_id,
                'name' => $request->name,
                'email' => $request->email,
                'cv' => $cvPath, // Save the file path for CV
                'original_cv_name' => $originalName, // Save the original file name
                'portfolio_url' => $request->portfolio_url, // Save the portfolio URL
            ]);

            return response([
                "status" => true,
                "message" => "Portfolio Upload successfully",
                "data" => $data
            ], 200);
        } else {
            return redirect()->back()->with('error', 'Invalid CV file');
        }
    }
    public function portfolioView(Request $request)
    {
        $data = Portfolio::latest()->first();
        return response(['status' => true, 'message' => 'Portfolio Updated', 'data' => $data], 200);
    }




    /**
     * Get user statistics based on role
     * Endpoint: GET /api/user/stats
     */
    public function getUserStats(Request $request)
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthenticated'
                ], 401);
            }

            $role = strtolower($user->role);

            switch ($role) {
                case 'expert/freelancer':
                    return $this->getFreelancerStats($user);

                case 'bd':
                case 'bidder/company representative/middleman':
                    return $this->getBDStats($user);

                case 'client':
                default:
                    return $this->getClientStats($user);
            }
        } catch (\Exception $e) {
            Log::error('Error fetching user stats', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch user stats',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get freelancer-specific statistics
     */
    private function getFreelancerStats($user)
    {
        // Orders where user is the seller/freelancer
        $totalOrders = Order::where('seller_id', $user->id)->count();
        $completeOrders = Order::where('seller_id', $user->id)
            ->where('status', 'Completed')->count();
        $activeOrders = Order::where('seller_id', $user->id)
            ->whereIn('status', ['active', 'Project Started', 'Delivered'])->count();

        // Calculate success ratio
        $projectSuccessRatio = $totalOrders > 0 ?
            round(($completeOrders / $totalOrders) * 100, 2) : 0;

        // Monthly earnings (current month)
        $monthlyEarnings = Order::where('seller_id', $user->id)
            ->where('status', 'Completed')
            ->whereMonth('updated_at', Carbon::now()->month)
            ->whereYear('updated_at', Carbon::now()->year)
            ->sum('price');

        // Total earnings from completed orders
        $totalEarnings = Order::where('seller_id', $user->id)
            ->where('status', 'Completed')
            ->sum('price');

        return response()->json([
            'status' => true,
            'data' => [
                'projectSuccessRatio' => $projectSuccessRatio,
                'totalOrders' => $totalOrders,
                'completeOrders' => $completeOrders,
                'activeOrders' => $activeOrders,
                'monthlyEarnings' => round($monthlyEarnings ?: 0, 2),
                'totalEarnings' => round($totalEarnings ?: 0, 2),
            ]
        ]);
    }

    /**
     * Get BD-specific statistics
     */
    private function getBDStats($user)
    {
        // Offers created by BD (total leads)
        $totalLeads = Offer::where('user_id', $user->id)->count();
        $convertedLeads = Offer::where('user_id', $user->id)
            ->where('status', 'Accepted')->count();
        $activeLeads = Offer::where('user_id', $user->id)
            ->where('status', 'pending')->count();

        // Calculate conversion rate
        $clientConversionRate = $totalLeads > 0 ?
            round(($convertedLeads / $totalLeads) * 100, 2) : 0;

        // Monthly conversions (offers accepted this month)
        $monthlyConversions = Offer::where('user_id', $user->id)
            ->where('status', 'Accepted')
            ->whereMonth('updated_at', Carbon::now()->month)
            ->whereYear('updated_at', Carbon::now()->year)
            ->count();

        // Revenue generated from BD's successful orders
        $revenueGenerated = Order::where('bd_id', $user->id)
            ->where('status', 'Completed')
            ->sum('price');

        return response()->json([
            'status' => true,
            'data' => [
                'clientConversionRate' => $clientConversionRate,
                'totalLeads' => $totalLeads,
                'convertedLeads' => $convertedLeads,
                'activeLeads' => $activeLeads,
                'monthlyConversions' => $monthlyConversions,
                'revenueGenerated' => round($revenueGenerated ?: 0, 2),
            ]
        ]);
    }

    /**
     * Get client-specific statistics
     */

   private function getClientStats($user)
{
    try {
        // Buyer requests posted by client
        $projectsPosted = BuyerRequest::where('client_id', $user->id)->count();

        // Orders where user is the client
        $activeProjects = Order::where('client_id', $user->id)
            ->whereIn('status', ['active', 'Project Started', 'Delivered'])
            ->count();

        $completedProjects = Order::where('client_id', $user->id)
            ->where('status', 'Completed')
            ->count();

        // Spending data
        $monthlySpent = Order::where('client_id', $user->id)
            ->where('status', 'Completed')
            ->whereMonth('updated_at', now()->month)
            ->whereYear('updated_at', now()->year)
            ->sum('price');

        $totalSpent = Order::where('client_id', $user->id)
            ->where('status', 'Completed')
            ->sum('price');

        // Format spending data by month
        $spending = Order::where('client_id', $user->id)
            ->where('status', 'Completed')
            ->select(
                DB::raw('SUM(price) as total_spent'),
                DB::raw('MONTH(updated_at) as month'),
                DB::raw('YEAR(updated_at) as year')
            )
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => (int)$item->month,
                    'year' => (int)$item->year,
                    'total_spent' => round($item->total_spent, 2)
                ];
            });

        // Reviews data
        $reviewsGiven = Rating::where('user_id', $user->id)->count();
        $averageRating = $reviewsGiven > 0
            ? round(Rating::where('user_id', $user->id)->avg('ratings'), 1)
            : 0;

        // Get reviews with proper relationships and formatted dates
        $buyerReviews = Rating::where('user_id', $user->id)
            ->with(['seller' => function($query) {
               $query->select(
    'id',
    DB::raw("CONCAT(fname, ' ', lname) AS name"),
    'image'
);

            }, 'order.gig' => function ($query) {
    $query->select('id', 'title');

            }])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($review) {
                return [
                    'id' => $review->id,
                    'rating' => $review->ratings,
                    'comment' => $review->comments,
                    'createdAt' => $review->created_at->toIso8601String(),
                    'freelancer' => [
                        'id' => $review->freelancer->id ?? null,
                        'name' => $review->freelancer->name ?? 'Unknown Freelancer',
                        'image' => $review->freelancer->image ?? null,
                    ],
                    'project' => [
                        'id' => $review->project->id ?? null,
                       'title' => $review->order->gig->title ?? 'Unknown Gig',

                    ]
                ];
            });

        // Rating distribution
        $ratingDistribution = Rating::where('user_id', $user->id)
            ->select('ratings', DB::raw('COUNT(*) as count'))
            ->groupBy('ratings')
            ->orderByDesc('ratings')
            ->get()
            ->mapWithKeys(function ($item) use ($reviewsGiven) {
                $percentage = $reviewsGiven > 0
                    ? round(($item->count / $reviewsGiven) * 100, 2)
                    : 0;
                return [(int)$item->ratings => $percentage];
            });

        return response()->json([
            'status' => true,
            'data' => [
                'projectsPosted' => $projectsPosted,
                'activeProjects' => $activeProjects,
                'completedProjects' => $completedProjects,
                'monthlySpent' => round($monthlySpent, 2),
                'totalSpent' => round($totalSpent, 2),
                'reviewsGiven' => $reviewsGiven,
                'averageRating' => $averageRating,
                'ratingDistribution' => $ratingDistribution,
                'spending' => $spending,
                'buyerReviews' => $buyerReviews
            ]
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Failed to fetch client stats',
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Get user activities based on role
     * Endpoint: GET /api/user/activities
     */
    public function getUserActivities(Request $request)
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthenticated'
                ], 401);
            }

            $role = strtolower($user->role);
            $activities = [];

            switch ($role) {
                case 'expert/freelancer':
                    $activities = $this->getFreelancerActivities($user);
                    break;

                case 'bd':
                case 'bidder/company representative/middleman':
                    $activities = $this->getBDActivities($user);
                    break;

                case 'client':
                default:
                    $activities = $this->getClientActivities($user);
                    break;
            }

            return response()->json([
                'status' => true,
                'data' => $activities
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching user activities', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch user activities',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get freelancer activities
     */
    private function getFreelancerActivities($user)
    {
        $activities = collect();

        // Recent orders as seller
        $recentOrders = Order::where('seller_id', $user->id)
            ->with(['client:id,fname,lname', 'gig:id,title'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentOrders as $order) {
            $clientName = $order->client ? $order->client->fname . ' ' . $order->client->lname : 'Unknown Client';
            $gigTitle = $order->gig ? $order->gig->title : 'Custom Project';

            $activities->push([
                'type' => 'order_' . strtolower(str_replace(' ', '_', $order->status)),
                'description' => $this->getOrderActivityDescription($order->status, $clientName, $gigTitle),
                'createdAt' => $order->created_at->toISOString(),
                'icon' => asset('assets/doubletick.webp')
            ]);
        }

        // Recent gigs created
        $recentGigs = Gig::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get();

        foreach ($recentGigs as $gig) {
            $activities->push([
                'type' => 'gig_created',
                'description' => "Created new gig: {$gig->title}",
                'createdAt' => $gig->created_at->toISOString(),
                'icon' => asset('assets/doubletick.webp')
            ]);
        }

        return $activities->sortByDesc('createdAt')->take(10)->values();
    }

    /**
     * Get BD activities
     */
    private function getBDActivities($user)
    {
        $activities = collect();

        // Recent offers created
        $recentOffers = Offer::where('user_id', $user->id)
            ->with(['buyer:id,fname,lname'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentOffers as $offer) {
            $buyerName = $offer->buyer ? $offer->buyer->fname . ' ' . $offer->buyer->lname : 'Unknown Buyer';

            $activities->push([
                'type' => 'offer_' . strtolower($offer->status),
                'description' => $this->getOfferActivityDescription($offer->status, $buyerName, $offer->price),
                'createdAt' => $offer->created_at->toISOString(),
                'icon' => asset('assets/doubletick.webp')
            ]);
        }

        // Recent orders facilitated
        $recentOrders = Order::where('bd_id', $user->id)
            ->with(['client:id,fname,lname'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentOrders as $order) {
            $clientName = $order->client ? $order->client->fname . ' ' . $order->client->lname : 'Unknown Client';

            $activities->push([
                'type' => 'order_facilitated',
                'description' => "Facilitated order for {$clientName} - Status: {$order->status}",
                'createdAt' => $order->created_at->toISOString(),
                'icon' => asset('assets/doubletick.webp')
            ]);
        }

        // Recent bids spent
        $recentBids = Bid::where('user_id', $user->id)
            ->where('type', 'spend')
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get();

        foreach ($recentBids as $bid) {
            $activities->push([
                'type' => 'bid_spent',
                'description' => "Spent {$bid->amount} bids for {$bid->reason}",
                'createdAt' => $bid->created_at->toISOString(),
                'icon' => asset('assets/doubletick.webp')
            ]);
        }

        return $activities->sortByDesc('createdAt')->take(10)->values();
    }

    /**
     * Get client activities
     */
    private function getClientActivities($user)
    {
        $activities = collect();

        // Recent buyer requests
        $recentRequests = BuyerRequest::where('client_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentRequests as $request) {
            $activities->push([
                'type' => 'buyer_request_created',
                'description' => "Posted project: {$request->title}",
                'createdAt' => $request->created_at->toISOString(),
                'icon' => asset('assets/doubletick.webp')
            ]);
        }

        // Recent orders as client
        $recentOrders = Order::where('client_id', $user->id)
            ->with(['seller:id,fname,lname', 'gig:id,title'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentOrders as $order) {
            $sellerName = $order->seller ? $order->seller->fname . ' ' . $order->seller->lname : 'Unknown Seller';
            $gigTitle = $order->gig ? $order->gig->title : 'Custom Project';

            $activities->push([
                'type' => 'order_' . strtolower(str_replace(' ', '_', $order->status)),
                'description' => $this->getClientOrderActivityDescription($order->status, $sellerName, $gigTitle),
                'createdAt' => $order->created_at->toISOString(),
                'icon' => asset('assets/doubletick.webp')
            ]);
        }

        return $activities->sortByDesc('createdAt')->take(10)->values();
    }

    /**
     * Helper methods for activity descriptions
     */
    private function getOrderActivityDescription($status, $clientName, $gigTitle)
    {
        switch ($status) {
            case 'active':
                return "Started working on '{$gigTitle}' for {$clientName}";
            case 'Project Started':
                return "Project '{$gigTitle}' started for {$clientName}";
            case 'Delivered':
                return "Delivered '{$gigTitle}' to {$clientName}";
            case 'Completed':
                return "Completed '{$gigTitle}' for {$clientName}";
            default:
                return "Order '{$gigTitle}' status: {$status}";
        }
    }

    private function getOfferActivityDescription($status, $buyerName, $price)
    {
        switch ($status) {
            case 'pending':
                return "Sent offer to {$buyerName} for \${$price}";
            case 'Accepted':
                return "Offer accepted by {$buyerName} for \${$price}";
            case 'rejected':
                return "Offer declined by {$buyerName}";
            default:
                return "Offer to {$buyerName} - Status: {$status}";
        }
    }

    private function getClientOrderActivityDescription($status, $sellerName, $gigTitle)
    {
        switch ($status) {
            case 'active':
                return "Order placed with {$sellerName} for '{$gigTitle}'";
            case 'Project Started':
                return "{$sellerName} started work on '{$gigTitle}'";
            case 'Delivered':
                return "{$sellerName} delivered '{$gigTitle}'";
            case 'Completed':
                return "Completed order '{$gigTitle}' with {$sellerName}";
            default:
                return "Order '{$gigTitle}' with {$sellerName} - Status: {$status}";
        }
    }
}
