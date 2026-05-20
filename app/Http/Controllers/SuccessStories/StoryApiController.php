<?php

namespace App\Http\Controllers\SuccessStories;

use App\Http\Controllers\Controller;
use App\Models\SuccessStory;
use App\Models\SuccessStoryComment;
use App\Models\SuccessStoryLike;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;

class StoryApiController extends Controller
{
    /**
     * List: Sab stories with pagination
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->query('per_page', 10);

            $paginator = SuccessStory::withCount(['likes', 'comments'])
                ->latest()
                ->paginate($perPage);

            $paginator->getCollection()->transform(function ($story) {
                $story->story_content = Str::limit($story->story_content, 200, '...');
                return $story;
            });

            return response()->json([
                'status'     => 'success',
                'data'       => $paginator->items(),
                'pagination' => [
                    'total_records' => $paginator->total(),
                    'current_page'  => $paginator->currentPage(),
                    'total_pages'   => $paginator->lastPage(),
                    'per_page'      => $paginator->perPage(),
                    'next_page_url' => $paginator->nextPageUrl(),
                    'prev_page_url' => $paginator->previousPageUrl()
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data fetch karne mein masla aya: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Single story with likes, comments, aur has_liked status
     */
    public function show(Request $request, $id)
    {
        $currentUserId = $request->query('user_id');
        $ip = $request->ip();

        $story = SuccessStory::with([
            'comments' => fn($q) => $q->orderBy('created_at', 'desc'),
        ])
        ->withCount('likes')
        ->withExists(['likes as has_liked' => function ($query) use ($currentUserId, $ip) {
            $query->where('user_id', $currentUserId)->orWhere('ip_address', $ip);
        }])
        ->find($id);

        if (!$story) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Story not found'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $story
        ], 200);
    }

    /**
     * Comment post karna (rate limit: 2 per minute per IP)
     */
    public function storeComment(Request $request, $id)
    {
        $throttleKey = 'ss-comment-limit:' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 2)) {
            return response()->json([
                'status'  => false,
                'message' => 'Bohat zyada comments! 1 minute intezar karein.'
            ], 429);
        }

        $validator = Validator::make($request->all(), [
            'user_name' => 'required|string|max:100',
            'comment'   => 'required|string|max:1000',
            'user_id'   => 'nullable|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Story exist karti hai?
        if (!SuccessStory::find($id)) {
            return response()->json(['status' => false, 'message' => 'Story not found.'], 404);
        }

        $comment = SuccessStoryComment::create([
            'success_story_id' => $id,
            'user_id'          => $request->user_id ?? 0,
            'user_name'        => $request->user_name,
            'comment'          => $request->comment,
            'ip_address'       => $request->ip()
        ]);

        RateLimiter::hit($throttleKey, 60);

        return response()->json([
            'status'  => true,
            'message' => 'Comment posted successfully!',
            'data'    => $comment
        ], 201);
    }

    /**
     * Like / Unlike toggle
     */
    public function toggleLike(Request $request, $id)
    {
        $ip     = $request->ip();
        $userId = $request->user_id ?? 0;

        // Story exist karti hai?
        if (!SuccessStory::find($id)) {
            return response()->json(['status' => false, 'message' => 'Story not found.'], 404);
        }

        $existingLike = SuccessStoryLike::where('success_story_id', $id)
            ->where(function ($q) use ($userId, $ip) {
                if ($userId > 0) {
                    $q->where('user_id', $userId)->orWhere('ip_address', $ip);
                } else {
                    $q->where('ip_address', $ip);
                }
            })->first();

        if ($existingLike) {
            $existingLike->delete();
            return response()->json([
                'status'   => true,
                'is_liked' => false,
                'message'  => 'Unliked successfully.'
            ], 200);
        }

        SuccessStoryLike::create([
            'success_story_id' => $id,
            'user_id'          => $userId,
            'ip_address'       => $ip
        ]);

        return response()->json([
            'status'   => true,
            'is_liked' => true,
            'message'  => 'Liked successfully!'
        ], 200);
    }
}