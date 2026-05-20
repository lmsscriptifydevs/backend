<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ClientStory;
use App\Models\ClientStoryComment;
use App\Models\ClientStoryLike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;

class ClientStoryController extends Controller
{
    /**
     * Get all active client stories
     * Displays featured first and includes total likes count.
     */
    public function index()
    {
        $stories = ClientStory::withCount(['likes', 'comments']) 
        ->where('status', 'active')
        ->orderBy('is_featured', 'desc')
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json([
        'status' => true,
        'total_results' => $stories->count(),
        'data' => $stories
    ], 200);
}

    /**
     * Get single story details
     * Returns comments, basic user info, and the 'has_liked' status for the current user/IP.
     */
    public function show(Request $request, $id)
    {
        $currentUserId = $request->query('user_id');
        $ip = $request->ip();

        $story = ClientStory::with([
            'user' => function($query) {
                $query->select('id', 'fname', 'lname', 'image'); 
            },
            'comments' => function($query) {
                $query->orderBy('created_at', 'desc');
            }
        ])
        ->withCount('likes')
        // Check if the specific user or current IP has already liked this story
        ->withExists(['likes as has_liked' => function($query) use ($currentUserId, $ip) {
            $query->where('user_id', $currentUserId)->orWhere('ip_address', $ip);
        }])
        ->find($id);

        if (!$story) {
            return response()->json([
                'status' => false,
                'message' => 'Story not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $story
        ], 200);
    }

    /**
     * Store a new comment
     * Requires user_name and comment. Tracks IP and limits to 2 comments per minute.
     */
    public function storeComment(Request $request, $id)
    {
        // Anti-Spam: 1 IP se 1 minute mein sirf 2 comments allow hain
        $throttleKey = 'comment-limit:' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 2)) {
            return response()->json([
                'status' => false, 
                'message' => 'Bohat zyada comments! 1 minute intezar karein.'
            ], 429);
        }

        $validator = Validator::make($request->all(), [
            'user_name' => 'required|string|max:100',
            'comment' => 'required|string|max:1000',
            'user_id' => 'nullable|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false, 
                'errors' => $validator->errors()
            ], 422);
        }

        $comment = ClientStoryComment::create([
            'client_story_id' => $id,
            'user_id' => $request->user_id ?? 0, 
            'user_name' => $request->user_name,
            'comment' => $request->comment,
            'ip_address' => $request->ip()
        ]);

        // Rate limit hit register karein
        RateLimiter::hit($throttleKey, 60);

        return response()->json([
            'status' => true,
            'message' => 'Comment posted successfully!',
            'data' => $comment
        ], 201);
    }

    /**
     * Toggle Like/Unlike
     * Tracks both user_id (if logged in) and IP address to maintain a real record.
     */
    public function toggleLike(Request $request, $id)
    {
        $ip = $request->ip();
        $userId = $request->user_id ?? 0;
        $userName = $request->user_name ?? 'Guest User';

        // Check if already liked by this IP or User ID
        $existingLike = ClientStoryLike::where('client_story_id', $id)
            ->where(function($q) use ($userId, $ip) {
                if($userId > 0) {
                    $q->where('user_id', $userId)->orWhere('ip_address', $ip);
                } else {
                    $q->where('ip_address', $ip);
                }
            })->first();

        if ($existingLike) {
            $existingLike->delete();
            return response()->json([
                'status' => true, 
                'is_liked' => false, 
                'message' => 'Unliked successfully.'
            ], 200);
        }

        ClientStoryLike::create([
            'client_story_id' => $id,
            'user_id' => $userId,
            'user_name' => $userName,
            'ip_address' => $ip
        ]);

        return response()->json([
            'status' => true, 
            'is_liked' => true, 
            'message' => 'Liked successfully!'
        ], 200);
    }
}