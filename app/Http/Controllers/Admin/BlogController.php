<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;

use App\Models\Blog;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BlogController extends Controller
{
    public function index()
    {
        return Blog::latest()->paginate(10);
    }
    public function store(Request $request)
    {
        // Log raw incoming data
        \Log::info("DATA RECEIVED", $request->all());

        // Check if file is present
        $hasFile = $request->hasFile('cover_image');
        \Log::info("HAS FILE: " . ($hasFile ? 'YES' : 'NO'));

        if ($hasFile) {
            $file = $request->file('cover_image');

            \Log::info("COVER IMAGE DETAILS", [
                'originalName' => $file->getClientOriginalName(),
                'mimeType' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        // ✅ Validate the request
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'status' => 'required|in:Draft,Published',
            'cover_image' => 'nullable', // 8MB max
        ]);

        // ✅ Save blog post logic
        $blog = new Blog();
        $blog->title = $validated['title'];
        $blog->content = $validated['content'];
        $blog->status = $validated['status'];

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('blogs', 'public');
            $blog->cover_image = $path;
        }

        $blog->save();

        return response()->json([
            'message' => 'Blog created successfully!',
            'data' => $blog,
        ], 201);
    }


    public function show($id)
    {
        return Blog::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $blog = Blog::findOrFail($id);

        $request->validate([
            'title' => 'required|string',
            'content' => 'required',
            'status' => 'required|in:Published,Draft',
            'cover_image' => 'nullable|image|max:2048',
        ]);

        $blog->title = $request->title;
        $blog->content = $request->content;
        $blog->status = $request->status;

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('blog_images', 'public');
            $blog->cover_image = $path;
        }

        $blog->save();

        return response()->json($blog);
    }

    public function destroy($id)
    {
        $blog = Blog::findOrFail($id);
        $blog->delete();

        return response()->json(['message' => 'Blog deleted']);
    }
}
