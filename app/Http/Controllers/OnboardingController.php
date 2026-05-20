<?php

namespace App\Http\Controllers;

use App\Models\Users;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str; // For safe string truncation
use Carbon\Carbon;

/**
 * OnboardingController
 * This controller handles the entire onboarding process for Experts and Clients.
 * Optimized for performance and error-free database transactions.
 */
class OnboardingController extends Controller
{
    /**
     * Submit Full Onboarding Data
     * ---------------------------------------------------------
     * Final Version: A to Z Fixed. 
     * Handles: Personal Info, Occupation, Skills, Education, Certifications, Portfolios.
     */
    public function submitFullOnboarding(Request $request)
    {
        // Get the currently authenticated user via JWT or Session
        $user = auth()->user();

        // Security Check
        if (!$user) {
            return response()->json([
                'status' => false, 
                'message' => 'User session expired or not authenticated.'
            ], 401);
        }

        // ==========================================
        // 1. EXTENSIVE VALIDATION
        // ==========================================
        $validator = Validator::make($request->all(), [
            'fname'            => 'nullable|string|max:100',
            'lname'            => 'nullable|string|max:100',
            'level'            => 'nullable|string', 
            'primary_goal'     => 'nullable|string',
            'country'          => 'nullable|string',
            'city'             => 'nullable|string', 
            'state'            => 'nullable|string', 
            'postalCode'       => 'nullable|string', 
            'user_name'        => 'nullable|string|unique:users,user_name,' . $user->id, 
            'phone'            => 'nullable|string|max:25', 
            'bio'              => 'nullable|string|max:2500',
            'occupation'       => 'nullable|string|max:500', 
            'personal_website' => 'nullable|url|max:255',
            'image'            => 'nullable', 
            'skills'           => 'nullable|array',
            'educations'       => 'nullable|array',
            'certifications'   => 'nullable|array',
            'portfolios'       => 'nullable|array', 
        ], [
            'user_name.unique'     => 'Bhai, yeh username pehle se kisi ke paas hai.',
            'personal_website.url' => 'Website ka link sahi format mein likhein (e.g. https://...)'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false, 
                'message' => 'Validation Failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Use Database Transactions for Data Integrity
        DB::beginTransaction();

        try {
            // ==========================================
            // 2. PROFILE IMAGE LOGIC (File vs URL)
            // ==========================================
            if ($request->hasFile('image')) {
                // If a new physical file is uploaded
                $imageFile = $request->file('image');
                $imageName = time() . '_profile_' . Str::random(5) . '.' . $imageFile->getClientOriginalExtension();
                $imageFile->move(public_path('uploads/profile_images'), $imageName);
                $user->image = 'uploads/profile_images/' . $imageName; 
            } elseif ($request->filled('image')) {
                // If an existing URL or Google image path is sent
                $user->image = $request->input('image');
            }


$user->fname      = $request->input('fname', $user->fname ?? '');
$user->lname      = $request->input('lname', $user->lname ?? '');

$levelInput = $request->input('level');
$user->level = !empty($levelInput) ? $levelInput : ($user->level ?? 'level1');

$user->user_name  = $request->input('user_name', $user->user_name);
            $user->country    = $request->input('country', $user->country ?? '');
            $user->city       = $request->input('city', $user->city ?? '');              
            $user->state      = $request->input('state', $user->state ?? '');            
            $user->postalCode = $request->input('postalCode', $user->postalCode ?? ''); 
            $user->phone      = $request->input('phone', $user->phone ?? '');
            
            // Bio clean up and truncation
            $user->bio        = Str::limit($request->input('bio', $user->bio ?? ''), 1500, '');
            
            $user->agree_with_terms = 1;
            $user->is_onboarded     = 1;

            // Handle Role assignment if not already set
            if (empty($user->role) || strtolower($user->role) === 'user') {
                if ($request->has('role')) {
                    $user->role = $request->role;
                }
            }

            $user->save();

            // ==========================================
            // 4. EXTRA DETAILS (Onboarding Table)
            // ==========================================
            $existingDetails = DB::table('user_onboarding_details')->where('user_id', $user->id)->first();
            
            // 🔥 FIXED: Occupation text truncation to prevent DB crash
            $safeOccupation = Str::limit($request->input('occupation') ?? ($existingDetails->occupation ?? ''), 250, '');
            $safeGoal       = Str::limit($request->input('primary_goal') ?? ($existingDetails->primary_goal ?? ''), 250, '');

            DB::table('user_onboarding_details')->updateOrInsert(
                ['user_id' => $user->id],
                [
                    'primary_goal'     => $safeGoal,
                    'occupation'       => $safeOccupation,
                    'personal_website' => $request->input('personal_website') ?? ($existingDetails->personal_website ?? null),
                    'terms_agreed'     => 1,
                    'agreed_at'        => Carbon::now(),
                    'updated_at'       => Carbon::now(),
                    'created_at'       => $existingDetails ? $existingDetails->created_at : Carbon::now(),
                ]
            );

            // ==========================================
            // 5. SKILLS MANAGEMENT (Delete & Re-insert)
            // ==========================================
            Skill::where('user_id', $user->id)->delete();
            if ($request->has('skills') && is_array($request->skills)) {
                $skillsData = [];
                foreach ($request->skills as $skill) {
                    if (!empty($skill['skill'])) {
                        $skillsData[] = [
                            'user_id'    => $user->id,
                            'skill'      => Str::limit($skill['skill'], 100, ''),
                            'level'      => $skill['level'] ?? 'Intermediate',
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now()
                        ];
                    }
                }
                if (!empty($skillsData)) Skill::insert($skillsData);
            }

            // ==========================================
            // 6. EDUCATION MANAGEMENT (Fixed Year Issue)
            // ==========================================
            DB::table('user_educations')->where('user_id', $user->id)->delete();
            if ($request->has('educations') && is_array($request->educations)) {
                $eduData = [];
                foreach ($request->educations as $edu) {
                    if (!empty($edu['institution'])) {
                        $eduData[] = [
                            'user_id'      => $user->id,
                            'institution'  => Str::limit($edu['institution'], 255, ''),
                            'degree'       => Str::limit($edu['degree'] ?? 'N/A', 255, ''),
                            // 🔥 FIXED: passing_year now defaults to 0 if null
                            'passing_year' => (isset($edu['passing_year']) && is_numeric($edu['passing_year'])) ? (int)$edu['passing_year'] : 0,
                            'created_at'   => Carbon::now(),
                        ];
                    }
                }
                if (!empty($eduData)) DB::table('user_educations')->insert($eduData);
            }

            // ==========================================
            // 7. CERTIFICATIONS MANAGEMENT
            // ==========================================
            DB::table('user_certifications')->where('user_id', $user->id)->delete();
            if ($request->has('certifications') && is_array($request->certifications)) {
                $certData = [];
                foreach ($request->certifications as $cert) {
                    if (!empty($cert['name'])) {
                        $certData[] = [
                            'user_id'    => $user->id,
                            'name'       => Str::limit($cert['name'], 255, ''),
                            'issuer'     => Str::limit($cert['issuer'] ?? 'Unknown', 255, ''),
                            'year'       => is_numeric($cert['year'] ?? null) ? $cert['year'] : null,
                            'created_at' => Carbon::now(),
                        ];
                    }
                }
                if (!empty($certData)) DB::table('user_certifications')->insert($certData);
            }

            // ==========================================
            // 8. PORTFOLIO MANAGEMENT (Fixed File & Duplication)
            // ==========================================
            DB::table('portfolios')->where('user_id', $user->id)->delete();
            if ($request->has('portfolios') && is_array($request->portfolios)) {
                foreach ($request->portfolios as $key => $portfolio) {
                    if (!empty($portfolio['portfolio_url']) || !empty($portfolio['name'])) {
                        $cvPath = $portfolio['cv'] ?? null;
                        
                        // Internal loop check for CV file upload
                        if ($request->hasFile("portfolios.$key.cv")) {
                            $cvFile = $request->file("portfolios.$key.cv");
                            $cvName = time() . '_cv_' . Str::random(5) . '.' . $cvFile->getClientOriginalExtension();
                            $cvFile->move(public_path('uploads/cvs'), $cvName);
                            $cvPath = 'uploads/cvs/' . $cvName;
                        }

                        DB::table('portfolios')->insert([
                            'user_id'       => $user->id,
                            'name'          => Str::limit($portfolio['name'] ?? null, 255, ''),
                            'email'         => $portfolio['email'] ?? null,
                            'cv'            => $cvPath,
                            'portfolio_url' => $portfolio['portfolio_url'] ?? null,
                            'created_at'    => Carbon::now(),
                            'updated_at'    => Carbon::now(),
                        ]);
                    }
                }
            }

            // ==========================================
            // 9. FINAL COMPLETION CALCULATION
            // ==========================================
            $user->profile_completion = $this->calculateProfileCompletion($user);
            $user->save();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Profile updated successfully!',
                'profile_completion' => $user->profile_completion . '%',
                'data' => $user
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            // Logging for internal use
            \Log::error('Onboarding Error: ' . $e->getMessage());
            
            return response()->json([
                'status' => false, 
                'message' => 'Database Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Logic for profile completion percentage calculation.
     */
    private function calculateProfileCompletion($user)
    {
        $percentage = 20; // Default startup
        
        if ($user->email_verify == 1) $percentage += 10;
        if (!empty($user->phone)) $percentage += 20;
        if (!empty($user->image)) $percentage += 20;
        
        // Count skills from DB
        $hasSkills = DB::table('skills')->where('user_id', $user->id)->exists();
        if ($hasSkills) $percentage += 20;
        
        if (!empty($user->bio)) $percentage += 10;
        
        return ($percentage > 100) ? 100 : $percentage;
    }

    /**
     * Fetch all profile data for the dashboard or edit profile.
     */
    public function getUserOnboardingData()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        try {
            // Get all related data
            $onboardingDetails = DB::table('user_onboarding_details')->where('user_id', $user->id)->first();
            $skills            = Skill::where('user_id', $user->id)->get(['skill', 'level']);
            $educations        = DB::table('user_educations')->where('user_id', $user->id)->get();
            $certifications    = DB::table('user_certifications')->where('user_id', $user->id)->get();
            $portfolios        = DB::table('portfolios')->where('user_id', $user->id)->get()->map(function($p) {
                if ($p->cv && !filter_var($p->cv, FILTER_VALIDATE_URL)) {
                    $p->cv = asset($p->cv);
                }
                return $p;
            });

            // Format Profile Image with Full URL
            $profileImageUrl = $user->image;
            if ($profileImageUrl && !filter_var($profileImageUrl, FILTER_VALIDATE_URL)) {
                $profileImageUrl = asset($profileImageUrl);
            }

            return response()->json([
                'status' => true,
                'message' => 'Data retrieved successfully',
                'data' => [
                    'profile' => [
                        'id' => $user->id,
                        'fname' => $user->fname,
                        'lname' => $user->lname,
                        'user_name' => $user->user_name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'country' => $user->country,
                        'city' => $user->city,
                        'state' => $user->state,
                        'postalCode' => $user->postalCode,
                        'level' => $user->level,
                        'bio' => $user->bio,
                        'image' => $profileImageUrl,
                        'role' => $user->role,
                        'profile_completion' => $user->profile_completion . '%',
                        'is_onboarded' => $user->is_onboarded,
                    ],
                    'extra_details'  => $onboardingDetails,
                    'skills'         => $skills,
                    'educations'     => $educations,
                    'certifications' => $certifications,
                    'portfolios'     => $portfolios,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false, 
                'message' => 'Fetching error', 
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if onboarding is complete for route guards.
     */
    public function checkOnboardingStatus()
    {
        $user = auth()->user();
        if (!$user) return response()->json(['status' => false], 401);

        return response()->json([
            'status' => true,
            'is_onboarded' => $user->is_onboarded ? 1 : 0,
            'profile_completion' => $user->profile_completion . '%'
        ], 200);
    }

    /**
     * API to check username uniqueness in real-time.
     */
    public function checkUsername(Request $request)
    {
        $request->validate(['user_name' => 'required|string|min:3']);
        
        $exists = Users::where('user_name', $request->user_name)
                    ->where('id', '!=', auth()->id()) 
                    ->exists();

        return response()->json([
            'available' => !$exists,
            'message'   => $exists ? 'Taken' : 'Available'
        ]);
    }
}