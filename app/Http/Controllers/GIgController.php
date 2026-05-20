<?php

namespace App\Http\Controllers;

use App\Models\Category;

use App\Models\Gig;
use App\Models\Gigfaq;
use App\Models\Giggallery;
use App\Models\Gigpackage;
use App\Models\SubCategory;
use App\Models\Users;
use App\Models\DraftGig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GigController extends Controller
{
    /************ Gig Functions ************/

    public function gigOverView(Request $request)
    {
        $request->validate([
            'category_id' => 'required',
            'subcategory_id' => 'required',
            'title' => 'required',
            'tags' => 'required|array',
        ]);

        $category = Category::find($request->category_id);
        if (!$category) {
            return response([
                "status" => false,
                "message" => "Invalid category id"
            ], 400);
        }

        $subCategory = SubCategory::find($request->subcategory_id);
        if (!$subCategory) {
            return response([
                "status" => false,
                "message" => "Invalid subCategory id"
            ], 400);
        }

        $gig = new Gig();
        $gig->user_id = auth()->id();
        $gig->category_id = $request->category_id;
        $gig->subcategory_id = $request->subcategory_id;
        $gig->title = $request->title;
        $gig->tags = json_encode($request->tags);
        $gig->status = "draft";
        $gig->save();

        return response([
            "status" => true,
            "message" => "Gig overview successfully added",
            "data" => $gig
        ], 200);
    }

    /**
     * Accepts flat package payloads (legacy) or packages object:
     * - packages.basic / standard / premium (preferred)
     * - OR title_basic, total_basic, etc. (legacy)
     */
    public function gigPackage(Request $request)
    {
        $request->validate([
            'gig_id' => 'required|integer'
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        // remove existing packages for fresh create
        Gigpackage::where('gig_id', $request->gig_id)->delete();

        // Preferred: nested packages array
        if ($request->has('packages') && is_array($request->packages)) {
            $this->createPackages($request->gig_id, $request);
        } else {
            // Legacy: flat keys (title_basic, total_basic, etc.)
            $this->createPackagesFromFlatKeys($request->gig_id, $request);
        }

        $gig = Gig::with('packages')->find($request->gig_id);
        return response([
            "status" => true,
            "message" => "Packages successfully created/updated",
            "data" => $gig
        ], 200);
    }

    public function gigQuestion(Request $request)
    {
        $allQuestion = $request->allquestion ?? $request->faq ?? [];

        if (!is_array($allQuestion) || count($allQuestion) === 0) {
            return response([
                "status" => false,
                "message" => "No questions provided"
            ], 400);
        }

        DB::beginTransaction();
        try {
            $lastGigId = null;

            // Delete existing FAQs for this gig
            $gigId = $request->gig_id ?? ($allQuestion[0]['gig_id'] ?? null);
            if ($gigId) {
                Gigfaq::where('gig_id', $gigId)->delete();
            }

            foreach ($allQuestion as $questions) {
                $currentGigId = $questions['gig_id'] ?? $request->gig_id ?? null;
                $lastGigId = $currentGigId;

                if (!$currentGigId) {
                    continue;
                }

                $gig = Gig::find($currentGigId);
                if (!$gig) {
                    DB::rollBack();
                    return response([
                        "status" => false,
                        "message" => "Invalid gig id in questions payload",
                        "invalid_gig_id" => $currentGigId
                    ], 404);
                }

                if (!empty($questions['question'])) {
                    $gigFaq = new Gigfaq();
                    $gigFaq->gig_id = $currentGigId;
                    $gigFaq->question = $questions['question'] ?? '';
                    $gigFaq->answer = $questions['answer'] ?? '';
                    $gigFaq->save();
                }
            }

            DB::commit();

            $gig = Gig::with('packages', 'faq')->find($lastGigId);
            return response([
                "status" => true,
                "message" => "Questions added successfully",
                "data" => $gig
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error saving questions', ['error' => $e->getMessage(), 'payload' => $request->all()]);
            return response([
                "status" => false,
                "message" => "Failed to save questions: " . $e->getMessage()
            ], 500);
        }
    }

    public function gigDescription(Request $request)
    {
        $request->validate([
            "gig_id" => "required|integer",
            "description" => "required|string",
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        $gig->description = $request->description;
        $gig->save();

        $gig = Gig::with('packages', 'faq')->find($request->gig_id);
        return response([
            "status" => true,
            "message" => "Description added successfully",
            "data" => $gig
        ], 200);
    }

    public function gigRequirement(Request $request)
    {
        $request->validate([
            "gig_id" => "required|integer",
            "requirement" => "required"
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        $gig->requirement = is_array($request->requirement) ? json_encode($request->requirement) : $request->requirement;
        $gig->save();

        $gig = Gig::with('packages', 'faq')->find($request->gig_id);
        return response([
            "status" => true,
            "message" => "Requirement added successfully",
            "data" => $gig
        ], 200);
    }

    public function gigGallery(Request $request)
    {
        $request->validate([
            "gig_id" => "required|integer"
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        return $this->createGallery($request, $request->gig_id, false);
    }

/**
 * PUBLISH GIG (handles creating, editing, and publishing from drafts)
 */
public function gigPublish(Request $request)
{
    Log::info("gigPublish started", ["request_data" => $request->all()]);
    DB::beginTransaction();

    try {
        $gigId = $request->gig_id ?? null;
        $draftId = $request->draft_id ?? null;
        $gig = null;

        // CASE 1: Edit existing gig from a draft
        if ($gigId && $draftId) {
            Log::info("Editing existing gig from draft", ["gig_id" => $gigId, "draft_id" => $draftId]);

            $draftGig = DraftGig::where('id', $draftId)
                ->where('user_id', auth()->id())
                ->first();

            if (!$draftGig) {
                return response(["status" => false, "message" => "Draft gig not found"], 404);
            }

            $gig = Gig::find($gigId);
            if (!$gig) {
                return response(["status" => false, "message" => "Existing gig not found"], 404);
            }

            // Update base gig fields
            $gig->category_id = $draftGig->category_id;
            $gig->subcategory_id = $draftGig->subcategory_id;
            $gig->title = $draftGig->gig_title ?? '';
            $gig->tags = json_encode($this->safeDecode($draftGig->tags));
            $gig->description = $draftGig->description ?? '';
            $gig->requirement = json_encode($this->safeDecode($draftGig->requirements));
            $gig->save();

            // Delete old packages & FAQs
            Gigpackage::where('gig_id', $gigId)->delete();
            Gigfaq::where('gig_id', $gigId)->delete();

            // Rebuild from draft
            $this->convertDraftToGig($draftGig, $gig);
        }

        // CASE 2: Publish draft as new gig
        elseif ($draftId) {
            Log::info("Publishing draft gig", ["draft_id" => $draftId]);

            $draftGig = DraftGig::where('id', $draftId)
                ->where('user_id', auth()->id())
                ->first();

            if (!$draftGig) {
                return response(["status" => false, "message" => "Draft gig not found"], 404);
            }

            $gig = $this->convertDraftToGig($draftGig);
        }

        // CASE 3: Create new gig from request
        else {
            Log::info("Creating new gig directly from request");
            $gig = $this->createGigFromRequestData($request);

            if (!$gig) {
                DB::rollBack();
                return response([
                    "status" => false,
                    "message" => "Failed to create gig — missing required fields"
                ], 422);
            }
        }

        // VALIDATION
        $validation = $this->validateGigForPublishing($gig);
        if (!$validation['valid']) {
            DB::rollBack();
            return response([
                "status" => false,
                "message" => $validation['message'],
                "missing_fields" => $validation['missing_fields']
            ], 422);
        }

        // PUBLISH GIG
        $gig->status = "publish";
        $gig->save();
        DB::commit();

        $publishedGig = Gig::with(['packages', 'faq', 'media'])->find($gig->id);
        return response([
            "status" => true,
            "message" => "Gig published successfully",
            "data" => $publishedGig
        ], 200);

    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error("Error in gigPublish", [
            "error" => $e->getMessage(),
            "trace" => $e->getTraceAsString()
        ]);
        return response([
            "status" => false,
            "message" => "Failed to publish gig: " . $e->getMessage()
        ], 500);
    }
}

/**
 * Convert draft gig → live gig (handles arrays, JSON, and file transfers)
 */
private function convertDraftToGig(DraftGig $draftGig, Gig $gig = null): Gig
{
    $gig = $gig ?? new Gig();
    $gig->user_id = auth()->id();
    $gig->draft_id = $draftGig->id;
    $gig->category_id = $draftGig->category_id ?? null;
    $gig->subcategory_id = $draftGig->subcategory_id ?? null;
    $gig->title = $draftGig->gig_title ?? '';
    $gig->tags = json_encode($this->safeDecode($draftGig->tags));
    $gig->description = $draftGig->description ?? '';
    $gig->requirement = json_encode($this->safeDecode($draftGig->requirements));
    $gig->status = "published";
    $gig->save();

    // PACKAGES
    $packages = $this->safeDecode($draftGig->packages);
    if (!empty($packages)) {
        foreach (['basic', 'standard', 'premium'] as $type) {
            $data = $packages[$type] ?? null;
            if (!is_array($data)) continue;

            Gigpackage::create([
                'gig_id' => $gig->id,
                'title' => $data['title'] ?? ucfirst($type),
                'description' => $data['description'] ?? '',
                'delivery_time' => (int)($data['delivery_time'] ?? 1),
                'ravision' => ($data['revisions'] === 'unlimited') ? 'unlimited' : (int)($data['revisions'] ?? 0),

                'total' => (float)($data['price'] ?? 0),
                'type' => $type,
            ]);
        }
    } else {
        Log::warning("No packages found for draft gig", ["draft_id" => $draftGig->id]);
    }

    // FAQS
    $faqs = $this->safeDecode($draftGig->faqs);
    if (!empty($faqs)) {
        foreach ($faqs as $faq) {
            if (!empty($faq['question'])) {
                Gigfaq::create([
                    'gig_id' => $gig->id,
                    'question' => $faq['question'],
                    'answer' => $faq['answer'] ?? ''
                ]);
            }
        }
    }

    // FILES
    $this->transferFilesFromDraft($draftGig, $gig->id);
    return $gig;
}

/**
 * Safe JSON decode helper
 */
private function safeDecode($data)
{
    if (is_array($data)) return $data;
    if (is_object($data)) return (array)$data;
    if (is_string($data)) {
        $decoded = json_decode($data, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : [];
    }
    return [];
}

/**
 * Transfer draft files → gig gallery
 */
private function transferFilesFromDraft(DraftGig $draftGig, int $gigId): void
{
    Log::info("Transferring files", ["draft_id" => $draftGig->id, "gig_id" => $gigId]);
    $gigGallery = Giggallery::firstOrNew(['gig_id' => $gigId]);

    $images = $this->safeDecode($draftGig->images);
    $videos = $this->safeDecode($draftGig->videos);
    $pdfs   = $this->safeDecode($draftGig->pdfs);

    // IMAGES
    $i = 1;
    foreach ($images as $img) {
        if ($i > 3) break;
        if (!empty($img)) {
            $field = "image{$i}";
            $gigGallery->$field = $this->safeCopyFile($img, 'images');
            $i++;
        }
    }

    // VIDEO
    if (!empty($videos)) {
        $videoPath = $videos['video'] ?? reset($videos);
        if (!empty($videoPath)) {
            $gigGallery->video = $this->safeCopyFile($videoPath, 'videos');
        }
    }

    // PDFS
    $count = 1;
    foreach ($pdfs as $pdf) {
        if ($count > 2) break;
        if (!empty($pdf)) {
            $field = "pdf_file{$count}";
            $gigGallery->$field = $this->safeCopyFile($pdf, 'documents');
            $count++;
        }
    }

    $gigGallery->save();
    Log::info("Gallery saved", ["gig_id" => $gigId]);
}

/**
 * Safely copy files from draft → permanent gig folders
 */
private function safeCopyFile(string $filePath, string $type): string
{
    try {
        if (empty($filePath)) return null;

        $oldPath = public_path($filePath);
        $fileName = pathinfo($filePath, PATHINFO_BASENAME);

        $folders = [
            'images' => 'uploads/gig/images',
            'videos' => 'uploads/gig/videos',
            'documents' => 'uploads/gig/documents'
        ];

        $newDir = $folders[$type] ?? 'uploads/gig/files';
        $newPath = "{$newDir}/{$fileName}";

        if (!File::exists(public_path($newDir))) {
            File::makeDirectory(public_path($newDir), 0755, true);
        }

        if (File::exists($oldPath)) {
            File::copy($oldPath, public_path($newPath));
            return $newPath;
        }

        // fallback: external URLs or missing files
        return $filePath;
    } catch (\Throwable $e) {
        Log::warning("File copy failed", ["file" => $filePath, "error" => $e->getMessage()]);
        return $filePath;
    }
}

    /**
     * Create gig from request data
     */
    private function createGigFromRequestData(Request $request)
    {
        Log::info("createGigFromRequestData method started", ["request_data" => $request->all()]);

        try {
            DB::beginTransaction();

            $title = $request->title ?? $request->gigTitle ?? null;

            $requiredFields = ['category_id', 'subcategory_id', 'tags'];
            $missing = [];

            foreach ($requiredFields as $field) {
                if (!$request->has($field) || empty($request->$field)) {
                    $missing[] = $field;
                }
            }

            if (empty($title)) {
                $missing[] = 'title';
            }

            if (!empty($missing)) {
                Log::warning("Missing required fields for gig creation", ["missing_fields" => $missing]);
                DB::rollBack();
                return null;
            }

            $gig = new Gig();
            $gig->user_id = auth()->id();
            $gig->category_id = $request->category_id;
            $gig->subcategory_id = $request->subcategory_id;
            $gig->title = $title;
            $gig->tags = json_encode($request->tags);
            $gig->status = "draft";
            $gig->save();

            $gigId = $gig->id;
            Log::info("Gig overview created", ["gig_id" => $gigId]);

            // description
            if ($request->has('description') && $request->description) {
                $gig->description = $request->description;
                $gig->save();
                Log::info("Gig description added", ["gig_id" => $gigId]);
            }

            // requirements
            if ($request->has('requirements') && !empty($request->requirements)) {
                $gig->requirement = is_array($request->requirements) ? json_encode($request->requirements) : $request->requirements;
                $gig->save();
                Log::info("Gig requirement added", ["gig_id" => $gigId]);
            }

            // packages
            if ($request->has('packages') && is_array($request->packages)) {
                Log::info("Package data detected, creating packages", ["gig_id" => $gigId]);
                $this->createPackages($gigId, $request);
            } else {
                $this->createPackagesFromFlatKeys($gigId, $request);
            }

            // FAQ
            $faqPayload = $request->allquestion ?? $request->faq ?? null;
            if ($faqPayload && is_array($faqPayload) && count($faqPayload) > 0) {
                Log::info("FAQ data detected, creating questions", ["gig_id" => $gigId]);
                $this->createQuestions($gigId, $faqPayload);
            }

            // gallery
            if ($request->has('images') || $request->hasFile('image1') || $request->hasFile('image2') || $request->hasFile('image3')) {
                Log::info("Gallery data detected, creating gallery", ["gig_id" => $gigId]);
                $this->createGallery($request, $gigId, true);
            }

            DB::commit();
            Log::info("Gig creation transaction committed", ["gig_id" => $gigId]);
            return $gig;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error creating gig from request', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);
            return null;
        }
    }

    /**
     * Create packages for gig from nested structure
     */
    private function createPackages(int $gigId, Request $request): void
    {
        $packages = $request->packages;

        foreach (['basic', 'standard', 'premium'] as $type) {
            if (!isset($packages[$type]) || !is_array($packages[$type])) {
                continue;
            }

            $data = $packages[$type];

            // Skip empty packages
            if (empty($data['title']) && empty($data['price'])) {
                continue;
            }

            $pkg = new Gigpackage();
            $pkg->gig_id = $gigId;
            $pkg->title = $data['title'] ?? '';
            $pkg->description = $data['description'] ?? ($data['desc'] ?? '');
            $pkg->delivery_time = $data['delivery_time'] ?? ($data['days'] ?? 1);
            $pkg->ravision = $data['revisions'] ?? ($data['ravision'] ?? $data['revision'] ?? 0);
            $pkg->total = $data['price'] ?? $data['total'] ?? 0;
            $pkg->type = $type;
            $pkg->save();
        }
    }

    /**
     * Backwards compatible package creation
     */
    private function createPackagesFromFlatKeys(int $gigId, Request $request): void
    {
        // basic
        if ($request->has('title_basic') || $request->has('total_basic')) {
            $basic = new Gigpackage();
            $basic->gig_id = $gigId;
            $basic->title = $request->title_basic ?? '';
            $basic->description = $request->description_basic ?? '';
            $basic->delivery_time = $request->delivery_time_basic ?? 1;
            $basic->ravision = $request->ravision_basic ?? 0;
            $basic->total = $request->total_basic ?? 0;
            $basic->type = "basic";
            $basic->save();
        }

        // standard
        if ($request->has('title_standard') || $request->has('total_standard')) {
            $standard = new Gigpackage();
            $standard->gig_id = $gigId;
            $standard->title = $request->title_standard ?? '';
            $standard->description = $request->description_standard ?? '';
            $standard->delivery_time = $request->delivery_time_standard ?? 1;
            $standard->ravision = $request->ravision_standard ?? 0;
            $standard->total = $request->total_standard ?? 0;
            $standard->type = "standard";
            $standard->save();
        }

        // premium
        if ($request->has('title_premium') || $request->has('total_premium')) {
            $premium = new Gigpackage();
            $premium->gig_id = $gigId;
            $premium->title = $request->title_premium ?? '';
            $premium->description = $request->description_premium ?? '';
            $premium->delivery_time = $request->delivery_time_premium ?? 1;
            $premium->ravision = $request->ravision_premium ?? 0;
            $premium->total = $request->total_premium ?? 0;
            $premium->type = "premium";
            $premium->save();
        }
    }

    /**
     * Create FAQ questions
     */
    private function createQuestions(int $gigId, array $allQuestion): void
    {
        foreach ($allQuestion as $questions) {
            if (!empty($questions['question'])) {
                $q = new Gigfaq();
                $q->gig_id = $gigId;
                $q->question = $questions['question'] ?? ($questions['q'] ?? '');
                $q->answer = $questions['answer'] ?? ($questions['a'] ?? '');
                $q->save();
            }
        }
    }

    /**
     * Create/Update gallery record
     */
    private function createGallery(Request $request, int $gig_id, bool $silent = false)
    {
        try {
            // Validate request data including file types and sizes
            $validationRules = [
                "image1" => "sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:5120",
                "image2" => "sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:5120",
                "image3" => "sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:5120",
                "video" => "sometimes|mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime|max:10240",
                "pdf_file1" => "sometimes|mimes:pdf|max:5120",
                "pdf_file2" => "sometimes|mimes:pdf|max:5120",
            ];

            // Only validate if we have actual files uploaded
            $hasFiles = false;
            foreach (array_keys($validationRules) as $field) {
                if ($request->hasFile($field)) {
                    $hasFiles = true;
                    break;
                }
            }

            if ($hasFiles) {
                $validator = Validator::make($request->all(), $validationRules);
                if ($validator->fails()) {
                    if ($silent) return false;
                    return response([
                        "status" => false,
                        "message" => "File validation failed",
                        "errors" => $validator->errors()
                    ], 422);
                }
            }

            // Find gig
            $gig = Gig::find($gig_id);
            if (!$gig) {
                if ($silent) return false;
                return response([
                    "status" => false,
                    "message" => "Invalid gig ID"
                ], 404);
            }

            $gigImages = Giggallery::firstOrNew(['gig_id' => $gig_id]);
            $isNew = !$gigImages->exists;

            // Define file configurations
            $fileConfigurations = [
                'image1' => ['path' => 'uploads/gig/images', 'field' => 'image1'],
                'image2' => ['path' => 'uploads/gig/images', 'field' => 'image2'],
                'image3' => ['path' => 'uploads/gig/images', 'field' => 'image3'],
                'video' => ['path' => 'uploads/gig/videos', 'field' => 'video'],
                'pdf_file1' => ['path' => 'uploads/gig/documents', 'field' => 'pdf_file1'],
                'pdf_file2' => ['path' => 'uploads/gig/documents', 'field' => 'pdf_file2'],
            ];

            // Process files using a loop
            foreach ($fileConfigurations as $fileKey => $config) {
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);
                    $fileName = $this->generateFileName($file);

                    // Create directory if it doesn't exist
                    if (!File::exists(public_path($config['path']))) {
                        File::makeDirectory(public_path($config['path']), 0755, true);
                    }

                    $file->move(public_path($config['path']), $fileName);
                    $gigImages->{$config['field']} = $fileName;
                }
            }

            // Handle images array from JSON payload
            if ($request->has('images') && is_array($request->images)) {
                $i = 1;
                foreach ($request->images as $img) {
                    if ($i > 3) break;
                    $field = "image{$i}";
                    if (is_array($img) && isset($img['path'])) {
                        $gigImages->$field = $img['path'];
                    } elseif (is_string($img)) {
                        $gigImages->$field = $img;
                    }
                    $i++;
                }
            }
            
            
            // 👇================ YAHAN NAYA CODE ADD KIYA HAI ================👇
            
            // Handle URL strings for video and PDF (when pre-uploaded via upload-media)
            $urlFields = ['video', 'pdf_file1', 'pdf_file2'];
            foreach ($urlFields as $field) {
                if (!$request->hasFile($field) && $request->has($field) && is_string($request->$field) && !empty($request->$field)) {
                    $gigImages->$field = $request->$field;
                }
            }
            
            // 👆================================================================👆
            
            
            

            $gigImages->save();

            if ($silent) {
                return true;
            }

            $gig->load('packages', 'faq', 'media');
            return response([
                "status" => true,
                "message" => $isNew ? "Media added successfully" : "Media updated successfully",
                "data" => $gig
            ], 200);

        } catch (\Exception $e) {
            Log::error('Gallery creation failed: ' . $e->getMessage(), [
                'gig_id' => $gig_id,
                'trace' => $e->getTraceAsString()
            ]);

            if ($silent) {
                return false;
            }

            return response([
                "status" => false,
                "message" => "Error processing your request: " . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate unique filename for uploaded files
     */
    private function generateFileName($file): string
    {
        $extension = $file->getClientOriginalExtension();
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeName = Str::slug($originalName);
        return $safeName . '_' . uniqid() . '_' . time() . '.' . $extension;
    }

    /**
     * Validate gig has all required data for publishing
     */
    private function validateGigForPublishing(Gig $gig): array
    {
        $missingFields = [];

        // Basic validation
        if (empty($gig->title)) $missingFields[] = 'title';
        if (empty($gig->description)) $missingFields[] = 'description';
        if (empty($gig->category_id)) $missingFields[] = 'category_id';
        if (empty($gig->subcategory_id)) $missingFields[] = 'subcategory_id';
        if (empty($gig->requirement)) $missingFields[] = 'requirements';

        // Check if packages exist
        $packagesCount = Gigpackage::where('gig_id', $gig->id)->count();
        if ($packagesCount === 0) $missingFields[] = 'packages';

        // Check if at least one image exists in gallery
        $gallery = Giggallery::where('gig_id', $gig->id)->first();
        if (!$gallery || (empty($gallery->image1) && empty($gallery->image2) && empty($gallery->image3))) {
            $missingFields[] = 'images';
        }

        if (!empty($missingFields)) {
            return [
                'valid' => false,
                'message' => 'Gig is missing required fields for publishing',
                'missing_fields' => $missingFields
            ];
        }

        return [
            'valid' => true,
            'message' => 'Gig is ready for publishing'
        ];
    }

    public function gigDelete($id)
    {
        $gig = Gig::find($id);

        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        DB::beginTransaction();
        try {
            // Delete related records
            Gigpackage::where('gig_id', $id)->delete();
            Gigfaq::where('gig_id', $id)->delete();
            Giggallery::where('gig_id', $id)->delete();

            $gig->delete();

            DB::commit();

            return response([
                "status" => true,
                "message" => "Gig deleted successfully"
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting gig: ' . $e->getMessage());
            return response([
                "status" => false,
                "message" => "Failed to delete gig"
            ], 500);
        }
    }

    //////// UPDATE GIG METHODS ////////

    public function updateGigOverView(Request $request)
    {
        $request->validate([
            'gig_id' => 'required',
            'category_id' => 'required',
            'subcategory_id' => 'required',
            'title' => 'required',
            'tags' => 'required',
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        $gig->category_id = $request->category_id;
        $gig->subcategory_id = $request->subcategory_id;
        $gig->title = $request->title;
        $gig->tags = json_encode($request->tags);
        $gig->save();

        return response([
            "status" => true,
            "message" => "Gig overview updated successfully",
            "data" => $gig
        ], 200);
    }

    public function updateGigPackage(Request $request)
    {
        $request->validate([
            'gig_id' => 'required',
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        // Delete existing packages
        Gigpackage::where('gig_id', $request->gig_id)->delete();

        // Use the same package creation logic for consistency
        if ($request->has('packages') && is_array($request->packages)) {
            $this->createPackages($request->gig_id, $request);
        } else {
            $this->createPackagesFromFlatKeys($request->gig_id, $request);
        }

        $gig = Gig::with('packages')->find($request->gig_id);
        return response([
            "status" => true,
            "message" => "Gig packages updated successfully",
            "data" => $gig
        ], 200);
    }

    public function updateGigQuestion(Request $request)
    {
        $request->validate([
            'gig_id' => 'required',
            'questions' => 'required|array',
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        // Delete existing questions
        Gigfaq::where('gig_id', $request->gig_id)->delete();

        // Create new questions
        foreach ($request->questions as $question) {
            if (!empty($question['question'])) {
                $gigFaq = new Gigfaq();
                $gigFaq->gig_id = $request->gig_id;
                $gigFaq->question = $question['question'];
                $gigFaq->answer = $question['answer'] ?? '';
                $gigFaq->save();
            }
        }

        $gig = Gig::with('packages', 'faq')->find($request->gig_id);
        return response([
            "status" => true,
            "message" => "Gig questions updated successfully",
            "data" => $gig
        ], 200);
    }

    public function updateGigDescription(Request $request)
    {
        $request->validate([
            'gig_id' => 'required',
            'description' => 'required',
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        $gig->description = $request->description;
        $gig->save();

        $gig = Gig::with('packages', 'faq')->find($request->gig_id);
        return response([
            "status" => true,
            "message" => "Gig description updated successfully",
            "data" => $gig
        ], 200);
    }

    public function updateGigRequirement(Request $request)
    {
        $request->validate([
            'gig_id' => 'required',
            'requirement' => 'required|array',
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        $gig->requirement = json_encode($request->requirement);
        $gig->save();

        $gig = Gig::with('packages', 'faq')->find($request->gig_id);
        return response([
            "status" => true,
            "message" => "Gig requirements updated successfully",
            "data" => $gig
        ], 200);
    }

    public function updateGigGallery(Request $request)
    {
        $request->validate([
            'gig_id' => 'required',
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        // Use the improved gallery creation method
        return $this->createGallery($request, $request->gig_id, false);
    }

    public function updateGigPublish(Request $request)
    {
        $request->validate([
            'gig_id' => 'required',
        ]);

        $gig = Gig::find($request->gig_id);
        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Invalid gig id"
            ], 404);
        }

        // Validate before publishing
        $validation = $this->validateGigForPublishing($gig);
        if (!$validation['valid']) {
            return response([
                "status" => false,
                "message" => $validation['message'],
                "missing_fields" => $validation['missing_fields']
            ], 422);
        }

        $gig->status = "publish";
        $gig->save();

        $gig = Gig::with('packages', 'faq', 'media')->find($request->gig_id);
        return response([
            "status" => true,
            "message" => "Gig has been successfully published",
            "data" => $gig
        ], 200);
    }

// CATEGORY WISE GIGS
    public function categoryWiseGigs(Request $request)
    {
        // 1. Inputs get karna
        $perPage = $request->input('per_page', 4);
        $page = $request->input('page', 1);
        $categoryId = $request->input('category_id');
        $search = $request->input('search');

        // 2. Categories fetch karna
        $categories = Category::all();

        // 3. Base Query banana aur relations load karna
        $query = Gig::where('status', 'publish')
            // ---> Media Validation <---
            ->whereHas('media', function($q) {
                $q->where('is_live', 1)
                  ->whereNotNull('image1')
                  ->where('image1', '!=', '');
            })
            ->with(['media', 'faq', 'packages', 'seller', 'category'])
            ->withCount('ratings')
            ->withAvg('ratings', 'ratings');

        // 4. Specific Category Filter (Agar apply kiya gaya ho)
        if ($categoryId && $categoryId !== 'All Categories') {
            $query->where('category_id', $categoryId);
        }

        // 5. Advanced Search Logic (Title, Description, Tags, Category Name)
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%')
                  // Tags mein search (Agar Gigs table mein column hai)
                  ->orWhere('tags', 'like', '%' . $search . '%')
                  // Category ke naam mein search
                  ->orWhereHas('category', function ($catQuery) use ($search) {
                      $catQuery->where('name', 'like', '%' . $search . '%');
                  });
            });
        }

        // 6. Pagination apply karna
        $gigs = $query->paginate($perPage, ['*'], 'page', $page);

        // 7. API Response return karna
        return response([
            "status" => true,
            "message" => "Gigs fetched successfully",
            "categories" => $categories,
            "data" => $gigs->items(),
            "pagination" => [
                "current_page" => $gigs->currentPage(),
                "per_page" => $gigs->perPage(),
                "total" => $gigs->total(),
                "total_pages" => $gigs->lastPage(),
            ]
        ], 200);
    }

    public function gigDetail(Request $request)
    {
        $gig = Gig::where('id', $request->id)
            ->with(['category', 'subcategory', 'media', 'faq', 'packages', 'seller', 'ratings.user', 'lastDelivery'])
            ->first();

        if (!$gig) {
            return response([
                "status" => false,
                "message" => "Gig not found"
            ], 404);
        }

        return response([
            "status" => true,
            "message" => "Gig details retrieved successfully",
            "data" => $gig
        ], 200);
    }

    public function gigUser(Request $request)
    {
        $user = Users::where('id', $request->id)
            ->with(['skills', 'gigs.media', 'gigs.faq', 'gigs.packages', 'gigs.ratings'])
            ->first();

        if (!$user) {
            return response([
                "status" => false,
                "message" => "User not found"
            ], 404);
        }

        return response([
            "status" => true,
            "message" => "User gigs retrieved successfully",
            "data" => $user
        ], 200);
    }

    public function userGigDetail(Request $request)
    {
        $gigs = Gig::where('user_id', $request->user_id)
    ->with(['packages', 'category', 'subcategory', 'media', 'faq', 'seller', 'ratings','draft'])
    ->get();

// Assuming you want to get drafts for the same 'draft_id' for all gigs
$draftIds = $gigs->pluck('draft_id')->unique(); // Get unique draft_id values
$drafts = DraftGig::whereIn('id', $draftIds)
    ->where('user_id', $request->user_id)
    ->get();

Log::info("GigController@userGigDetail called and gigs found", ['gigs' => $gigs , 'drafts' => $drafts]);


        return response([
            "status" => true,
            "message" => "User gigs retrieved successfully",
            "data" => $gigs
        ], 200);
    }

    // DRAFT METHODS
    public function saveDraft(Request $request)
    {
        $request->validate([
            'gig_data' => 'required|json',
            'current_step' => 'required|integer',
            'user_id' => 'required'
        ]);

        // Save to drafts table
        $draft = DraftGig::updateOrCreate(
            ['user_id' => auth()->user()->id],
            [
                'gig_data' => $request->gig_data,
                'current_step' => $request->current_step,
                'last_saved' => now()
            ]
        );

        return response([
            "status" => true,
            "message" => "Draft saved successfully",
            "data" => $draft
        ], 200);
    }

    public function getDraft(Request $request)
    {
        $draft = DraftGig::where('user_id', auth()->user()->id)->first();

        return response([
            "status" => true,
            "message" => "Draft retrieved successfully",
            "data" => $draft
        ], 200);
    }
}
