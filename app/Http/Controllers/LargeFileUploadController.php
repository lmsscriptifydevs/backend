<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Exception;

class LargeFileUploadController extends Controller
{
    /**
     * Optimized Chunk Upload with Full URL Path
     */
    public function newUploadChunk(Request $request)
    {
        $request->validate([
            'chunk'        => 'required|file',
            'chunk_index'  => 'required|integer',
            'total_chunks' => 'required|integer',
            'file_name'    => 'required|string',
            'offer_id'     => 'required|exists:offers,id',
        ]);

        $user = auth()->user();

        try {
            $offer = Offer::findOrFail($request->offer_id);
            $order = Order::where('offer_id', $offer->id)->firstOrFail();

            // 1. Security Check
            if ((int)$user->id !== (int)$order->seller_id) {
                return response()->json(['status' => false, 'message' => 'Unauthorized upload'], 403);
            }

            // 2. Paths Setup
            $fileName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $request->file_name);
            $tempDir = base_path('uploads/temp_chunks');
            $tempPath = $tempDir . '/' . $order->id . '_' . $fileName;
            $finalDir = base_path('uploads/project-files/' . $order->id);

            if (!File::exists($tempDir)) File::makeDirectory($tempDir, 0775, true);
            if (!File::exists($finalDir)) File::makeDirectory($finalDir, 0775, true);

            // 3. Append Chunk
            $chunk = $request->file('chunk');
            $out = fopen($tempPath, $request->chunk_index == 0 ? "wb" : "ab");
            if ($out) {
                $in = fopen($chunk->getPathname(), "rb");
                while ($buff = fread($in, 4096)) {
                    fwrite($out, $buff);
                }
                fclose($in);
                fclose($out);
            }

            // 4. Final Merge Logic
            if ($request->chunk_index == $request->total_chunks - 1) {
                
                $finalName = time() . '_' . $fileName;
                $finalPath = $finalDir . '/' . $finalName;

                // Move from temp to final destination
                File::move($tempPath, $finalPath);

                // 5. Database Update (Saving Full URL in Path)
                $attachments = $order->delivery_attachments;
                
                if (!is_array($attachments)) {
                    $attachments = json_decode($attachments, true) ?: [];
                }

                // Pehle relative path banayein
                $relativeUrlPath = 'uploads/project-files/' . $order->id . '/' . $finalName;
                
                // Ab url() helper se Full URL banayein
                $fullUrl = url($relativeUrlPath); 

                $newFile = [
                    'name' => $request->file_name,
                    'path' => $fullUrl, // Ab yahan Full URL (https://...) save hoga
                    'type' => File::mimeType($finalPath),
                    'size' => File::size($finalPath),
                    'uploaded_at' => now()->toDateTimeString()
                ];

                $attachments[] = $newFile;
                
                $order->delivery_attachments = $attachments;
                $order->save();

                return response()->json([
                    'status' => true,
                    'message' => 'File uploaded and saved successfully!',
                    'file_info' => $newFile
                ], 200);
            }

            return response()->json([
                'status' => true,
                'message' => 'Chunk ' . ($request->chunk_index + 1) . ' uploaded successfully.',
            ], 200);

        } catch (Exception $e) {
            Log::error("Custom Dir Upload Error: " . $e->getMessage());
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}