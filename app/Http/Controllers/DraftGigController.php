<?php

namespace App\Http\Controllers;

use App\Models\DraftGig;
use App\Models\Gig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DraftGigController extends Controller
{
    /**
     * Get all draft gigs for the authenticated user
     */
    public function index()
    {
        $draftGigs = DraftGig::where('user_id', auth()->id())
            ->orderBy('last_saved', 'desc')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $draftGigs
        ]);
    }

    /**
     * Store or update a draft gig
     */
public function store(Request $request)
{
    Log::info("DraftGigController@store called", ['request' => $request->all()]);

    // Decode JSON string fields if sent via FormData
    $decodedFields = ['tags', 'faqs', 'packages', 'requirements', 'images', 'documents'];
    foreach ($decodedFields as $field) {
        if ($request->has($field) && is_string($request->$field)) {
            try {
                $decoded = json_decode($request->$field, true);
                $request->merge([$field => $decoded ?: []]);
            } catch (\Exception $e) {
                $request->merge([$field => []]);
            }
        }
    }

    $subcategoryId = $request->input('subcategory_id');
    if ($subcategoryId && !\App\Models\SubCategory::where('id', $subcategoryId)->exists()) {
        $subcategoryId = null;
    }



    try {
        // Initialize file arrays
        $gigImages = [];
        $gigVideos = [];
        $gigPdfs = [];

        // Handle file uploads - BOTH methods for flexibility
        $uploadPaths = [
            'images' => 'uploads/gig/images',
            'videos' => 'uploads/gig/videos',
            'pdfs' => 'uploads/gig/documents'
        ];

        // Create directories if they don't exist
        foreach ($uploadPaths as $path) {
            $fullPath = public_path($path);
            if (!File::exists($fullPath)) {
                File::makeDirectory($fullPath, 0755, true);
            }
        }

        // METHOD 1: Handle individual file uploads (image1, image2, image3)
        for ($i = 1; $i <= 3; $i++) {
            $fieldName = "image{$i}";
            if ($request->hasFile($fieldName) && $request->file($fieldName)->isValid()) {
                $file = $request->file($fieldName);
                $fileName = $this->generateFileName($file, "gig_img_{$i}");
                $file->move(public_path($uploadPaths['images']), $fileName);
                Log::info("Image uploaded successfully", ['file' => $fileName, 'field' => $fieldName]);
                $gigImages[$fieldName] = $uploadPaths['images'] . '/' . $fileName;
            }
        }

        // METHOD 2: Handle images array with paths (from frontend)
        if ($request->has('images') && is_array($request->images)) {
            Log::info("Processing images array", ['images_count' => count($request->images)]);

            $i = 1;
            foreach ($request->images as $image) {
                if ($i > 3) break;

                $fieldName = "image{$i}";

                $fieldName = "image{$i}";

    if (is_array($image) && isset($image['base64'])) {
        // Handle base64 image
        $base64Data = $image['base64'];
        $fileName = $this->saveBase64Image($base64Data, "gig_img_{$i}");
        $gigImages[$fieldName] = $uploadPaths['images'] . '/' . $fileName;
        Log::info("Base64 image saved", ['file' => $fileName]);
    }
                // If it's a file upload in the array
                if ($image instanceof \Illuminate\Http\UploadedFile) {
                    $fileName = $this->generateFileName($image, "gig_img_{$i}");
                    $image->move(public_path($uploadPaths['images']), $fileName);
                    $gigImages[$fieldName] = $uploadPaths['images'] . '/' . $fileName;
                    Log::info("Image from array uploaded", ['file' => $fileName, 'field' => $fieldName]);
                }
                // If it's already a path string
                elseif (is_string($image)) {
                    $gigImages[$fieldName] = $image;
                    Log::info("Image path used from array", ['path' => $image, 'field' => $fieldName]);
                }
                // If it's an array with path
                elseif (is_array($image) && isset($image['path'])) {
                    $gigImages[$fieldName] = $image['path'];
                    Log::info("Image path from object used", ['path' => $image['path'], 'field' => $fieldName]);
                }

                $i++;
            }
        }

        // Handle video upload
        if ($request->hasFile('video') && $request->file('video')->isValid()) {
            $file = $request->file('video');
            $fileName = $this->generateFileName($file, "gig_video");
            $file->move(public_path($uploadPaths['videos']), $fileName);
            Log::info("Video uploaded successfully", ['file' => $fileName]);
            $gigVideos['video'] = $uploadPaths['videos'] . '/' . $fileName;
        } elseif ($request->has('video') && is_string($request->video)) {
            $gigVideos['video'] = $request->video;
        }

        // Handle PDF documents
        for ($i = 1; $i <= 2; $i++) {
            $fieldName = "pdf_file{$i}";
            if ($request->hasFile($fieldName) && $request->file($fieldName)->isValid()) {
                $file = $request->file($fieldName);
                $fileName = $this->generateFileName($file, "gig_doc_{$i}");
                $file->move(public_path($uploadPaths['pdfs']), $fileName);
                Log::info("PDF uploaded successfully", ['file' => $fileName]);
                $gigPdfs[$fieldName] = $uploadPaths['pdfs'] . '/' . $fileName;
            }
        }

        // Get existing draft if updating
        $draftGig = null;
        if ($request->has('draft_id')) {
            $draftGig = DraftGig::where('id', $request->draft_id)
                ->where('user_id', auth()->id())
                ->first();
        }

        // Prepare the data to save
        $draftData = [
            'user_id' => auth()->id(),
            'gig_title' => $request->input('gigTitle'),
            'category_id' => $request->input('category_id'),
            'subcategory_id' => $subcategoryId,
            'tags' => $request->input('tags', []),
            'packages' => $request->input('packages', []),
            'description' => $request->input('description'),
            'faqs' => $request->input('faqs', []),
            'requirements' => $request->input('requirements', []),
            'current_step' => $request->input('currentStep', 1),
            'last_saved' => $request->input('lastSaved', now()),
            'version' => $request->input('version', '1.0'),
            'is_draft' => $request->boolean('isDraft', true),
        ];

        // Handle file data - merge with existing files if updating
        if ($draftGig) {
            $existingImages = $draftGig->images ?? [];
            $existingVideos = $draftGig->videos ?? [];
            $existingPdfs = $draftGig->pdfs ?? [];

            // Merge new files with existing, new files override existing ones
            $draftData['images'] = array_merge($existingImages, $gigImages);
            $draftData['videos'] = array_merge($existingVideos, $gigVideos);
            $draftData['pdfs'] = array_merge($existingPdfs, $gigPdfs);

            // Clean up old files if they're being replaced
            $this->cleanupReplacedFiles($draftGig, $gigImages, $gigVideos, $gigPdfs);
        } else {
            $draftData['images'] = $gigImages;
            $draftData['videos'] = $gigVideos;
            $draftData['pdfs'] = $gigPdfs;
        }

        // Log the final data to be saved
        Log::info("Saving draft gig", [
            'draftData_files' => [
                'images_count' => count($draftData['images']),
                'videos_count' => count($draftData['videos']),
                'pdfs_count' => count($draftData['pdfs'])
            ]
        ]);

        // Create or update draft
        if ($draftGig) {
            $draftGig->update($draftData);
            $message = 'Draft updated successfully';
        } else {
            $draftGig = DraftGig::create($draftData);
            $message = 'Draft saved successfully';
        }

        return response()->json([
            'status'  => true,
            'message' => $message,
            'data'    => $draftGig
        ]);

    } catch (\Exception $e) {
        Log::error('Failed to save draft gig: ' . $e->getMessage(), [
            'user_id' => auth()->id(),
            'exception' => $e->getTraceAsString()
        ]);

        return response()->json([
            'status'  => false,
            'message' => 'An error occurred while saving the draft: ' . $e->getMessage()
        ], 500);
    }
}


private function saveBase64Image($base64Data, $prefix)
{
    // Extract the image data from base64 string
    if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $matches)) {
        $imageType = $matches[1];
        $imageData = substr($base64Data, strpos($base64Data, ',') + 1);
        $imageData = base64_decode($imageData);

        $fileName = $prefix . '_' . time() . '_' . uniqid() . '.' . $imageType;
        $filePath = public_path('uploads/gig/images/' . $fileName);

        file_put_contents($filePath, $imageData);

        return $fileName;
    }

    throw new \Exception('Invalid base64 image format');
}

/**
 * Generate consistent file names
 */
private function generateFileName($file, $prefix = "file")
{
    $extension = $file->getClientOriginalExtension();
    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
    $safeName = Str::slug($originalName);
    return $prefix . '_' . $safeName . '_' . uniqid() . '_' . time() . '.' . $extension;
}

/**
 * Clean up old files when they are replaced
 */
/**
 * Clean up old files when they are replaced
 */
private function cleanupReplacedFiles($draftGig, $newImages, $newVideos, $newPdfs)
{
    $uploadPaths = [
        'images' => 'uploads/gig/images',
        'videos' => 'uploads/gig/videos',
        'pdfs' => 'uploads/gig/documents'
    ];

    // Clean up replaced images
    $existingImages = $draftGig->images ?? [];
    foreach ($newImages as $key => $newFile) {
        if (isset($existingImages[$key]) && $existingImages[$key] !== $newFile) {
            $oldFilePath = public_path($existingImages[$key]);
            if (File::exists($oldFilePath) && strpos($oldFilePath, 'uploads/gig/') !== false) {
                File::delete($oldFilePath);
                Log::info("Old image deleted", ['file' => $oldFilePath]);
            }
        }
    }

    // Clean up replaced videos
    $existingVideos = $draftGig->videos ?? [];
    foreach ($newVideos as $key => $newFile) {
        if (isset($existingVideos[$key]) && $existingVideos[$key] !== $newFile) {
            $oldFilePath = public_path($existingVideos[$key]);
            if (File::exists($oldFilePath) && strpos($oldFilePath, 'uploads/gig/') !== false) {
                File::delete($oldFilePath);
                Log::info("Old video deleted", ['file' => $oldFilePath]);
            }
        }
    }

    // Clean up replaced PDFs
    $existingPdfs = $draftGig->pdfs ?? [];
    foreach ($newPdfs as $key => $newFile) {
        if (isset($existingPdfs[$key]) && $existingPdfs[$key] !== $newFile) {
            $oldFilePath = public_path($existingPdfs[$key]);
            if (File::exists($oldFilePath) && strpos($oldFilePath, 'uploads/gig/') !== false) {
                File::delete($oldFilePath);
                Log::info("Old PDF deleted", ['file' => $oldFilePath]);
            }
        }
    }
}



    /**
     * Get a single draft gig
     */
    public function show($id)
    {
        $draftGig = DraftGig::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        return response()->json([
            'status' => true,
            'data'   => $draftGig
        ]);
    }

    /**
     * Delete a draft gig
     */
    public function destroy($id)
    {
        $draftGig = DraftGig::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($draftGig->images) {
            foreach ($draftGig->images as $imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
        }

        if ($draftGig->video) {
            Storage::disk('public')->delete($draftGig->video);
        }

        if ($draftGig->documents) {
            foreach ($draftGig->documents as $docPath) {
                Storage::disk('public')->delete($docPath);
            }
        }

        $draftGig->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Draft deleted successfully'
        ]);
    }





}




// Enhanced validation rules
    // $validator = Validator::make($request->all(), [
    //     'gig_id'        => 'sometimes|exists:draft_gigs,id',
    //     'gigTitle'      => 'required|string|min:10|max:80',
    //     'category_id'   => 'required|integer',
    //     'subcategory_id'=> 'required|integer',
    //     'tags'          => 'required|array|min:1',
    //     'tags.*'        => 'string|max:20',
    //     'packages'      => 'required|array',
    //     'packages.basic' => 'required|array',
    //     'packages.basic.title' => 'required|string|max:50',
    //     'packages.basic.description'=> 'required|string|max:200',
    //     'packages.basic.delivery_time'=> 'required|integer|min:1',
    //     'packages.basic.revisions' => 'required|integer|min:0',
    //     'packages.basic.price' => 'required|numeric|min:5',
    //     'packages.standard' => 'required|array',
    //     'packages.standard.title' => 'required|string|max:50',
    //     'packages.standard.description'=> 'required|string|max:200',
    //     'packages.standard.delivery_time'=> 'required|integer|min:1',
    //     'packages.standard.revisions' => 'required|integer|min:0',
    //     'packages.standard.price' => 'required|numeric|min:5',
    //     'packages.premium' => 'required|array',
    //     'packages.premium.title' => 'required|string|max:50',
    //     'packages.premium.description'=> 'required|string|max:200',
    //     'packages.premium.delivery_time'=> 'required|integer|min:1',
    //     'packages.premium.revisions' => 'required|integer|min:0',
    //     'packages.premium.price' => 'required|numeric|min:5',
    //     'description' => 'required|string|min:30|max:2000',
    //     'requirements' => 'array',
    //     'requirements.*'=> 'string|max:100',
    //     'images' => 'array',
    //     'images.*.base64' => 'sometimes|string|startsWith:data:image/',
    //     'video' => 'nullable|string',
    //     'documents' => 'array',
    //     'currentStep' => 'nullable|integer|min:1',
    //     'lastSaved' => 'nullable|date',
    //     'version' => 'nullable|string|max:10',
    // ]);

    // if ($validator->fails()) {
    //     return response()->json([
    //         'status'  => false,
    //         'message' => 'Validation error',
    //         'errors'  => $validator->errors()
    //     ], 422);
    // }
