<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;

class FileUploadController extends Controller
{
    public function uploadMedia(Request $request)
    {
        // Bari files ke liye temporary time aur memory limit increase karna
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        // Validation rule set karna (yahan max limit 500MB rakhi hai -> 512000 KB)
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:jpg,jpeg,png,gif,webp,svg,mp4,avi,mov,mkv,webm,pdf|max:512000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => current($validator->errors()->all())
            ], 400);
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            
            // File ki extension aur size nikalna
            $extension = strtolower($file->getClientOriginalExtension());
            $fileSize = $file->getSize(); // Size in bytes
            
            // Unique file name generate karna
            $fileName = uniqid('media_') . '_' . time() . '.' . $extension;

            // Arrays for checking file types
            $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            $videoExts = ['mp4', 'avi', 'mov', 'mkv', 'webm'];
            $pdfExts   = ['pdf'];

            $targetFolder = '';
            $mediaType = '';

            // Decide folder based on extension
            if (in_array($extension, $imageExts)) {
                $targetFolder = 'images';
                $mediaType = 'image';
            } elseif (in_array($extension, $videoExts)) {
                $targetFolder = 'video';
                $mediaType = 'video';
            } elseif (in_array($extension, $pdfExts)) {
                $targetFolder = 'pdf';
                $mediaType = 'pdf';
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid file format.'
                ], 400);
            }

            // ==========================================
            // MAIN CHANGE: public_path() ki jagah base_path() use kiya hai
            // Yeh files ko "domain.com/uploads/gig/..." mein rakhega, "public" mein nahi.
            // ==========================================
            $destinationPath = base_path("uploads/gig/{$targetFolder}");

            // Agar folder exist nahi karta toh create karein
            if (!File::isDirectory($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }

            // File ko move karna
            try {
                $file->move($destinationPath, $fileName);

                // Frontend ke liye full URL generate karna
                // Note: url() function use kiya hai asset() ki bajaye taake public na aye
                $fileUrl = url("uploads/gig/{$targetFolder}/{$fileName}");

                return response()->json([
                    'status' => 'success',
                    'message' => 'File uploaded successfully.',
                    'data' => [
                        'file_url' => $fileUrl,
                        'file_name' => $fileName,
                        'file_type' => $mediaType,
                        'file_size_bytes' => $fileSize
                    ]
                ], 200);

            } catch (\Exception $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to save the file. ' . $e->getMessage()
                ], 500);
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => 'No file found in the request.'
        ], 400);
    }
}