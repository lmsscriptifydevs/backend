<?php

namespace App\Http\Controllers\Home;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Gig;
use Illuminate\Http\Request;

class HomeGigController extends Controller
{
    public function homeCategoryWiseGigs(Request $request)
    {
        $perPage = (int)$request->input('per_page', 4);
        $page = (int)$request->input('page', 1);
        $categoryId = $request->input('category_id');
        $search = $request->input('search');

        // 1. Gig Query with Strict SQL Filters
        $query = Gig::where('status', 'publish')
            ->whereHas('media', function($q) {
                $q->where('is_live', 1)
                  ->whereNotNull('image1')
                  ->where('image1', '!=', '');
            })
            ->whereRaw('CHAR_LENGTH(title) >= 50')
            ->whereRaw('CHAR_LENGTH(description) >= 500')
            // UPDATED: Specifying columns for seller to remove personal details
            ->with([
                'media', 
                'faq', 
                'packages', 
                'category',
                'seller' => function($q) {
                    $q->select('id', 'fname', 'lname', 'user_name', 'role', 'image', 'level', 'created_at', 'updated_at');
                }
            ])
            ->withCount('ratings')
            ->withAvg('ratings', 'ratings');

        // Category Filter
        if ($categoryId && $categoryId !== 'All Categories') {
            $query->where('category_id', $categoryId);
        }

        // Search Filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        // 2. Fetch results
        $allGigs = $query->get();

        // 3. PHP Level Filtering
        $filteredGigs = $allGigs->filter(function ($gig) {
            // Tags Check
            $tags = is_array($gig->tags) ? $gig->tags : json_decode($gig->tags, true);
            if (!$tags || count($tags) < 5) return false;

            // FAQ Check
            if (!$gig->faq || (is_countable($gig->faq) && count($gig->faq) < 1)) return false;

            // Packages Comparison
            $packages = collect($gig->packages);
            $basic = $packages->where('type', 'basic')->first();
            $standard = $packages->where('type', 'standard')->first();
            $premium = $packages->where('type', 'premium')->first();

            if (!$basic || !$standard || !$premium) return false;

            $parsePrice = fn($p) => (float) preg_replace('/[^0-9.]/', '', $p->total);
            
            $priceOk = $parsePrice($premium) >= $parsePrice($standard) && $parsePrice($standard) >= $parsePrice($basic);
            $revOk = (int)$premium->ravision >= (int)$standard->ravision && (int)$standard->ravision >= (int)$basic->ravision;
            $timeOk = (int)$premium->delivery_time >= (int)$standard->delivery_time && (int)$standard->delivery_time >= (int)$basic->delivery_time;

            return $priceOk && $revOk && $timeOk;
        })->values();

        // Filter Categories
        $activeCategoryIds = $filteredGigs->pluck('category_id')->unique();
        $categories = Category::whereIn('id', $activeCategoryIds)->get();

        // 4. Manual Pagination
        $totalGigs = $filteredGigs->count();
        $pagedData = $filteredGigs->slice(($page - 1) * $perPage, $perPage)->values();

        return response([
            "status" => true,
            "message" => "Gigs fetched successfully",
            "categories" => $categories,
            "data" => $pagedData,
            "pagination" => [
                "current_page" => $page,
                "per_page" => $perPage,
                "total" => $totalGigs,
                "total_pages" => (int)ceil($totalGigs / $perPage),
            ]
        ], 200);
    }
}