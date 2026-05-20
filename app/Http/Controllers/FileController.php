<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class FileController extends Controller
{
    public function download($folder, $filename)
    {
        // Define allowed folders
        $allowedFolders = ['messages', 'portfolios', 'gigs', 'profiles'];

        if (!in_array($folder, $allowedFolders)) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $path = storage_path("app/public/{$folder}/{$filename}");

        // Security checks
        if (!file_exists($path) || !is_file($path)) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // Additional authorization logic here
        // e.g., check if user owns the file or has permission

        return response()->file($path);
    }
}
