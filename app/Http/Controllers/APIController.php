<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\LoginDetail;
use App\Models\Users;
use App\Models\JobInvitation;
use App\Models\Wallet;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Models\PasswordReset;
use App\Models\Property;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Laravel\Sanctum\PersonalAccessToken;
use Jenssegers\Agent\Facades\Agent;
use Torann\GeoIP\Facades\GeoIP;
use App\Services\EmailService;
use App\Notifications\MyNotification;
use App\Events\JobInvitationCreated;
use Notification;
use App\Models\Bid;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;



class APIController extends Controller
{
    protected $emailService;

    public function __construct(EmailService $emailService)
    {
        $this->emailService = $emailService;
    }

    function generateUsernames($firstName, $lastName)
    {
        $firstName = strtolower($firstName);
        $lastName = strtolower($lastName);

        $firstName = preg_replace('/[^a-zA-Z0-9]/', '', $firstName);
        $lastName = preg_replace('/[^a-zA-Z0-9]/', '', $lastName);

        $usernames = array(
            $firstName . $lastName,
            $lastName . $firstName,
            $firstName . "_" . $lastName,
            $firstName . $lastName . rand(100, 999),
            $firstName . "_" . $lastName . "_" . rand(100, 999),
            substr($firstName, 0, 3) . "_" . $lastName . rand(100, 999)
        );

        return $usernames;
    }

    function testFunction()
    {
        $users = Users::all();
        foreach ($users as $key => $val) {
            Users::where('id', $val->id)->update([
                'referral_code' => $this->generateRandomString()
            ]);
        }
    }

    function add_categories()
    {
        $itCategories =  array(
            "Graphics & Design" => array(
                "Logo Design" => array(
                    "3D Logo Design",
                    "Business Logo Design",
                    "Minimalist Logo Design"
                ),
                "Brand Style Guides" => array(
                    "Branding Services",
                    "Brand Strategy",
                    "Brand Identity Design"
                ),
                "Game Design" => array(
                    "Character Design",
                    "Game Development",
                    "Game Art"
                ),
                "Graphics for Streamers" => array(
                    "Twitch Graphics",
                    "YouTube Graphics",
                    "Mixer Graphics"
                ),
                "Web & Mobile Design" => array(
                    "Website Design",
                    "App Design",
                    "UI/UX Design"
                ),
                "Social Media Design" => array(
                    "Facebook Post Design",
                    "Instagram Post Design",
                    "Social Media Banner Design"
                ),
                "Presentation Design" => array(
                    "PowerPoint Design",
                    "Keynote Design",
                    "Pitch Deck Design"
                ),
                "Infographic Design" => array(
                    "Informational Infographics",
                    "Statistical Infographics",
                    "Timeline Infographics"
                ),
                "Cartoons & Comics" => array(
                    "Comic Art",
                    "Caricatures & Portraits",
                    "Mascot Design"
                ),
                "Book & Album Covers" => array(
                    "eBook Covers",
                    "Paperback Covers",
                    "Album Art"
                )
            ),
            "Digital Marketing" => array(
                "Social Media Marketing" => array(
                    "Facebook Marketing",
                    "Instagram Marketing",
                    "Twitter Marketing"
                ),
                "SEO" => array(
                    "On-Page SEO",
                    "Off-Page SEO",
                    "Local SEO"
                ),
                "Email Marketing" => array(
                    "Email Campaign Setup",
                    "Newsletter Design",
                    "Email Copywriting"
                ),
                "Content Marketing" => array(
                    "Blog Strategy",
                    "Content Creation",
                    "Content Promotion"
                ),
                "Video Marketing" => array(
                    "YouTube Marketing",
                    "Video Ads",
                    "Video SEO"
                ),
                "Web Analytics" => array(
                    "Google Analytics Setup",
                    "Data Analysis",
                    "Reporting & Insights"
                ),
                "Influencer Marketing" => array(
                    "Influencer Outreach",
                    "Sponsored Content",
                    "Affiliate Marketing"
                ),
                "Crowdfunding" => array(
                    "Kickstarter Campaigns",
                    "Indiegogo Campaigns",
                    "Crowdfunding Strategy"
                ),
                "SEM (Search Engine Marketing)" => array(
                    "Google Ads",
                    "Bing Ads",
                    "PPC Campaigns"
                )
            ),
            "Writing & Translation" => array(
                "Articles & Blog Posts" => array(
                    "SEO Articles",
                    "Blog Writing",
                    "Copywriting"
                ),
                "Translation" => array(
                    "English to Spanish Translation",
                    "French to English Translation",
                    "Document Translation"
                ),
                "Proofreading & Editing" => array(
                    "Proofreading",
                    "Editing",
                    "Manuscript Editing"
                ),
                "Resumes & Cover Letters" => array(
                    "Resume Writing",
                    "Cover Letter Writing",
                    "LinkedIn Profile Optimization"
                ),
                "Technical Writing" => array(
                    "User Manuals",
                    "Product Descriptions",
                    "Technical Documentation"
                ),
                "Creative Writing" => array(
                    "Fiction Writing",
                    "Poetry Writing",
                    "Short Story Writing"
                ),
                "Business Copywriting" => array(
                    "Sales Copywriting",
                    "Website Copywriting",
                    "Email Copywriting"
                ),
                "Transcription" => array(
                    "Audio Transcription",
                    "Video Transcription",
                    "Interview Transcription"
                )
            ),
            "Video & Animation" => array(
                "Whiteboard & Animated Explainers" => array(
                    "Whiteboard Animation",
                    "Animated Explainer Videos",
                    "2D Animation"
                ),
                "Video Editing" => array(
                    "YouTube Video Editing",
                    "Short Video Ads",
                    "Promotional Videos"
                ),
                "Intros & Outros" => array(
                    "YouTube Intros",
                    "Logo Intros",
                    "Video Outros"
                ),
                "Live-Action Explainers" => array(
                    "Product Videos",
                    "Company Overview Videos",
                    "Testimonial Videos"
                ),
                "Logo Animation" => array(
                    "Animated Logos",
                    "Logo Stings",
                    "Logo Reveals"
                ),
                "Character Animation" => array(
                    "Character Design",
                    "Character Animation",
                    "Animated GIFs"
                ),
                "3D Product Animation" => array(
                    "Product Visualization",
                    "Product Demonstration",
                    "Product Rendering"
                ),
                "Lyric & Music Videos" => array(
                    "Lyric Videos",
                    "Music Visualizers",
                    "Music Video Editing"
                )
            ),
            "Music & Audio" => array(
                "Voice Over" => array(
                    "Male Voice Over",
                    "Female Voice Over",
                    "Commercial Voice Over"
                ),
                "Mixing & Mastering" => array(
                    "Audio Mixing",
                    "Audio Mastering",
                    "Podcast Editing"
                ),
                "Producers & Composers" => array(
                    "Music Production",
                    "Jingles & Drops",
                    "Background Music"
                ),
                "Singer-Songwriters" => array(
                    "Vocal Recording",
                    "Songwriting",
                    "Music Composition"
                ),
                "Session Musicians" => array(
                    "Guitar Recording",
                    "Drum Recording",
                    "Bass Recording"
                ),
                "Sound Effects" => array(
                    "Foley",
                    "Sound Design",
                    "Sound Editing"
                ),
                "Vocal Tuning & Editing" => array(
                    "Pitch Correction",
                    "Vocal Editing",
                    "Vocal Tuning"
                ),
                "Podcasting" => array(
                    "Podcast Editing",
                    "Podcast Production",
                    "Podcast Artwork"
                )
            ),
            "Programming & Tech" => array(
                "WordPress" => array(
                    "WordPress Customization",
                    "WordPress Security",
                    "WordPress Plugins"
                ),
                "Web Programming" => array(
                    "Front-End Development",
                    "Back-End Development",
                    "Full-Stack Development"
                ),
                "E-Commerce Development" => array(
                    "Shopify Development",
                    "WooCommerce Development",
                    "Magento Development"
                ),
                "Mobile Apps & Web" => array(
                    "iOS Development",
                    "Android Development",
                    "Cross-Platform Development"
                ),
                "Desktop Applications" => array(
                    "Windows App Development",
                    "Mac App Development",
                    "Linux App Development"
                ),
                "Data Analysis & Reports" => array(
                    "Data Visualization",
                    "Data Mining",
                    "Report Generation"
                ),
                "QA & Testing" => array(
                    "Functional Testing",
                    "Usability Testing",
                    "Performance Testing"
                ),
                "Databases" => array(
                    "Database Design",
                    "Database Management",
                    "SQL Queries"
                ),
                "Cybersecurity & Data Protection" => array(
                    "Penetration Testing",
                    "Security Audits",
                    "Data Encryption"
                )
            ),

            "Business" => array(
                "Virtual Assistant" => array(
                    "Administrative Support",
                    "Email Management",
                    "Data Entry"
                ),
                "Market Research" => array(
                    "Industry Research",
                    "Competitor Analysis",
                    "Market Surveys"
                ),
                "Business Plans" => array(
                    "Startup Business Plans",
                    "Investment Proposals",
                    "Financial Projections"
                ),
                "Legal Consulting" => array(
                    "Contract Drafting",
                    "Legal Research",
                    "Intellectual Property"
                ),
                "Financial Consulting" => array(
                    "Financial Planning",
                    "Investment Advice",
                    "Tax Consulting"
                ),
                "Project Management" => array(
                    "Agile Project Management",
                    "Scrum Master",
                    "Project Planning"
                ),
                "Business Tips" => array(
                    "Business Coaching",
                    "Business Strategy",
                    "Time Management"
                ),
                "Presentations" => array(
                    "Pitch Decks",
                    "Sales Presentations",
                    "Investor Presentations"
                )
            ),

            "Lifestyle" => array(
                "Online Lessons" => array(
                    "Language Lessons",
                    "Cooking Lessons",
                    "Fitness Training"
                ),
                "Arts & Crafts" => array(
                    "Illustration",
                    "Painting",
                    "Crafts & DIY"
                ),
                "Relationship Advice" => array(
                    "Dating Coaching",
                    "Marriage Counseling",
                    "Family Therapy"
                ),
                "Health & Wellness" => array(
                    "Nutrition Consulting",
                    "Life Coaching",
                    "Meditation Instruction"
                ),
                "Astrology & Readings" => array(
                    "Tarot Card Readings",
                    "Astrological Readings",
                    "Psychic Readings"
                )
            ),

            "Consulting" => array(
                "Business Consulting" => array(
                    "Strategy Consulting",
                    "Management Consulting",
                    "Operations Consulting"
                ),
                "Financial Consulting" => array(
                    "Investment Consulting",
                    "Financial Planning",
                    "Retirement Planning"
                ),
                "Marketing Consulting" => array(
                    "Branding Consulting",
                    "Digital Marketing Consulting",
                    "Market Research Consulting"
                ),
                "Legal Consulting" => array(
                    "Contract Consulting",
                    "Intellectual Property Consulting",
                    "Compliance Consulting"
                ),
                "HR Consulting" => array(
                    "Recruitment Consulting",
                    "Employee Training Consulting",
                    "HR Policy Consulting"
                ),
                "Technology Consulting" => array(
                    "IT Strategy Consulting",
                    "Cybersecurity Consulting",
                    "Software Development Consulting"
                )
            ),

            "Data" => array(
                "Data Analysis & Reports" => array(
                    "Data Visualization",
                    "Data Mining",
                    "Report Generation"
                ),
                "Data Entry" => array(
                    "Online Data Entry",
                    "Offline Data Entry",
                    "Data Cleansing"
                ),
                "Data Processing" => array(
                    "Data Conversion",
                    "Data Validation",
                    "Data Formatting"
                ),
                "Data Management" => array(
                    "Database Design",
                    "Database Management",
                    "Data Warehousing"
                ),
                "Data Science" => array(
                    "Machine Learning",
                    "Predictive Analytics",
                    "Data Modeling"
                ),
                "Data Engineering" => array(
                    "Data Pipelines",
                    "ETL Processes",
                    "Data Integration"
                )
            ),

            "AI Services" => array(
                "Machine Learning" => array(
                    "Model Development",
                    "Model Deployment",
                    "Model Evaluation"
                ),
                "Natural Language Processing (NLP)" => array(
                    "Text Analysis",
                    "Sentiment Analysis",
                    "Named Entity Recognition (NER)"
                ),
                "Computer Vision" => array(
                    "Image Recognition",
                    "Object Detection",
                    "Image Segmentation"
                ),
                "AI Chatbots" => array(
                    "Chatbot Development",
                    "Chatbot Integration",
                    "Chatbot Training"
                ),
                "AI Consulting" => array(
                    "AI Strategy Consulting",
                    "AI Implementation Consulting",
                    "AI Ethics Consulting"
                ),
                "Speech Recognition" => array(
                    "Voice Biometrics",
                    "Speech-to-Text Conversion",
                    "Speech Analytics"
                )
            )
        );

        foreach ($itCategories as $categoryName => $subCategories) {
            $category = new Category();
            $category->name = $categoryName;
            $category->save();

            $categoryId = $category->id;

            foreach ($subCategories as $subCategoryName => $subSubCategories) {
                $subCategory = new SubCategory();
                $subCategory->category_id = $categoryId;
                $subCategory->name = $subCategoryName;
                $subCategory->save();
                foreach ($subSubCategories as $subsubCategory) {
                    $subSubCategory = new SubCategory();
                    $subSubCategory->category_id = $categoryId;
                    $subSubCategory->parent_id = $subCategory->id;
                    $subSubCategory->name = $subsubCategory;
                    $subSubCategory->save();
                }
            }
        }
        return ["status" => true];
    }

    // Login with Tiered Authentication
    function login(Request $request)
    {
        requestValidate($request, [
            "email" => "required|email|exists:users,email",
            "password" => "required"
        ]);

        $user = Users::where('email', $request->email)->first();
        if (!$user) {
            return response(['status' => false, 'message' => 'Email address does not exist'], 404);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response(['status' => false, 'message' => 'Invalid password'], 403);
        }

        // Track login details
        $agent = $request->header('user-agent');
        $platform = Agent::platform();
        $clientIP = \Request::ip();
        $arr_ip = geoip()->getLocation($clientIP);
        $country = $arr_ip["country"] ?? 'Unknown';
        $city = $arr_ip["city"] ?? 'Unknown';
        $state = $arr_ip["state"] ?? 'Unknown';

        $loginDetails = LoginDetail::where('device_token', $request->device_token)->first();
        if (!$loginDetails) {
            $loginDetail = new LoginDetail();
            $loginDetail->email = $request->email;
            $loginDetail->device_token = $request->device_token;
            $loginDetail->browser = $agent;
            $loginDetail->os = $platform;
            $loginDetail->country = $country;
            $loginDetail->city = $city;
            $loginDetail->state = $state;
            $loginDetail->save();
        }

        // Delete existing tokens
        $user->tokens()->delete();

        // Create token with 30 days expiry for verified users
        $token = $user->createToken($request->email, ['*'], now()->addDays(30))->plainTextToken;
        $expiresAt = now()->addDays(30)->toDateTimeString();

        // Check email verification status
        if ($user->email_verify != 1) {
            // Return limited access token for unverified users
            return response()->json([
                'code' => 200,
                'status' => true,
                'message' => 'Login successful. Please verify your email to access all features.',
                'data' => $user,
                'access_token' => $token,
                'expires_at' => $expiresAt,
                'requires_verification' => true,
                'email_verified' => false
            ]);
        }

        // Full access for verified users
        return response()->json([
            'code' => 200,
            'status' => true,
            'message' => 'Login Successful',
            'data' => $user,
            'access_token' => $token,
            'expires_at' => $expiresAt,
            'requires_verification' => false,
            'email_verified' => true
        ]);
    }

    function refreshToken(Request $request)
    {
        Log::info("Refreshing token for user:", ['user_id' => $request->user()->id ?? null]);
        $user = $request->user();

        if (!$user) {
            return response(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        // Delete old token and create new one
        $user->currentAccessToken()->delete();

        $token = $user->createToken(
            name: $user->email,
            abilities: ['*'],
            expiresAt: now()->addDays(60)
        )->plainTextToken;

        return response()->json([
            'status' => true,
            'access_token' => $token,
            'expires_at' => now()->addDays(60)->toDateTimeString()
        ]);
    }

    public function validateToken(Request $request)
    {
        try {
            $user = $request->user();

            return response()->json([
                'success' => true,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->fname . ' ' . $user->lname,
                    'email' => $user->email,
                    'role' => $user->role,
                    'email_verified' => (bool)$user->email_verify
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token validation failed'
            ], 401);
        }
    }

    function generateRandomString($length = 10)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        $maxIndex = strlen($characters) - 1;

        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $maxIndex)];
        }

        return $randomString;
    }

function register(Request $request)
    {
        Log::info('Register Request:', $request->all());

        requestValidate($request, [
            "fname" => "required",
            "lname" => "required",
            "email" => "required|email|unique:users,email",
            "password" => "required|min:6",
            "role" => "required"
        ]);

        DB::beginTransaction();

        try {
            $user = new Users();
            $user->fname = $request->fname;
            $user->lname = $request->lname;
            $user->user_name = $request->user_name ?? strtolower($request->fname . $request->lname) . rand(9, 999);
            $user->email = $request->email;
            $user->agree_with_terms = $request->agree_with_terms ?? 0;
            $user->email_verify = 0;
            $user->phone_verify = 0;
            $user->password = Hash::make($request->password);
            $user->role = $request->role;
            
            // 🎁 Yaheen par 50 bids assign ho rahi hain
            $user->total_bids = 50;

            // Referral Logic
            if ($request->referral_code) {
                $referralCode = trim($request->referral_code);
                $refUser = Users::whereRaw('LOWER(referral_code) = ?', [strtolower($referralCode)])->first();

                if ($refUser) {
                    $user->reffered_by = $refUser->id;
                    $refUser->increment('total_bids', 50);
                    $refUser->increment('referral_earning', 1);

                    if ($refUser->reffered_by) {
                        $firstLevelReferrer = Users::find($refUser->reffered_by);
                        if ($firstLevelReferrer) {
                            $firstLevelReferrer->increment('total_bids', 25);
                        }
                        if ($firstLevelReferrer && $firstLevelReferrer->reffered_by) {
                            $secondLevelReferrer = Users::find($firstLevelReferrer->reffered_by);
                            if ($secondLevelReferrer) {
                                $secondLevelReferrer->increment('total_bids', 12);
                            }
                        }
                    }
                } else {
                    return response()->json(['status' => false, 'message' => "Referral Code is Invalid"], 400);
                }
            }

            $user->referral_code = $this->generateRandomString();
            $user->save(); // User database mein save ho gaya

            // Verification Token & Setup
            $verificationToken = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            PasswordReset::updateOrCreate(
                ['email' => $user->email],
                ['token' => $verificationToken, 'created_at' => now()]
            );

            $authToken = $user->createToken($user->email, ['basic'], now()->addHours(24))->plainTextToken;

            // ── DB Notification ──────────────────────────────────────
            $notifyData = [
                'from_name' => 'GrapeTask Team',
                'to_email'  => $user->email,
                'to_name'   => $user->fname . ' ' . $user->lname,
                'email_type'=> 'welcome_bids',
                'message'   => 'Congratulations! 50 free bids have been credited to your account as a welcome bonus.'
            ];
            // Aap apni MyNotification class use kar rahe hain
            Notification::send($user, new MyNotification($notifyData));

            // ── EMAIL to NEW USER (Beautiful HTML Format) ─────────────────
            try {
                // Aapka banaya hua custom $this->sendEmail function yahan call hoga
                $this->sendEmail(
                    $user->email,
                    $user->fname . ' ' . $user->lname,
                    "🎉 Welcome to GrapeTask! Here are your 50 Free Bids",
                    "Welcome Aboard! 🎉",
                    "<p>Hello <strong>{$user->fname}</strong>,</p>
                     <p>Welcome to GrapeTask! We are thrilled to have you join our platform.</p>
                     <p>As a welcome gift, we have automatically credited <strong>50 Free Bids</strong> to your account so you can start applying for jobs and gigs right away!</p>
                     <table width='100%' style='background:#F9F9FF;border-radius:8px;padding:16px;border-left:4px solid #6C47FF;margin:16px 0;'>
                       <tr><td style='padding:4px 0;'><strong>Bonus Received:</strong></td><td>50 Bids</td></tr>
                       <tr><td style='padding:4px 0;'><strong>Current Balance:</strong></td><td>{$user->total_bids} Bids</td></tr>
                     </table>
                     <p>But first, please verify your email using this code: <strong>{$verificationToken}</strong></p>
                     <p>Log in to your dashboard to check out the latest opportunities. Best of luck! 🚀</p>",
                    'Verify Email & Go to Dashboard',
                    url('/login'), // Ya jo bhi apka frontend ka login/verify URL hai
                    '#6C47FF'
                );
            } catch (\Exception $e) {
                Log::error('Welcome Bids Email sending failed: ' . $e->getMessage());
                // Email fail ho jaye tab bhi user ko error na mile, isliye isko separate try/catch mein rakha hai
            }

            DB::commit(); // Sab kuch theek hone ke baad database changes pakkay kar diye

            return response()->json([
                'status' => true,
                'message' => 'Registration successful. 50 Bids have been added to your account! Please verify your email to access all features.',
                'data' => $user,
                'access_token' => $authToken,
                'requires_verification' => true,
                'email_verified' => false,
                'token_expires_at' => now()->addHours(24)->toDateTimeString()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('User registration failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Registration failed: ' . $e->getMessage()], 500);
        }
    }

    public function user_reset_password(Request $request)
    {
        requestValidate($request, [
            "email" => "required|email",
            "password" => "required|min:6",
            'otp' => 'required|integer',
        ]);

        $passwordReset = PasswordReset::where('email', $request->email)
            ->where('token', $request->otp)
            ->first();

        if (!$passwordReset) {
            return response()->json(['status' => false, 'message' => 'Invalid OTP'], 400);
        }

        $user = Users::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'User not found'], 404);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        PasswordReset::where('email', $request->email)->delete();

        return response()->json(['status' => true, 'message' => 'Password has been reset successfully']);
    }

    // New: Resend Verification Email
    public function resendVerification(Request $request)
    {
        requestValidate($request, [
            'email' => 'required|email|exists:users,email',
        ]);

        $user = Users::where('email', $request->email)->first();

        if ($user->email_verify == 1) {
            return response()->json(['status' => false, 'message' => 'Email is already verified'], 400);
        }

        // Generate new verification token
        $verificationToken = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        PasswordReset::updateOrCreate(
            ['email' => $user->email],
            ['token' => $verificationToken, 'created_at' => now()]
        );

        try {
            Mail::send('mails.verification', ['user' => $user, 'token' => $verificationToken], function ($message) use ($user) {
                $message->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                $message->to($user->email, $user->fname . ' ' . $user->lname)->subject('Verify Your Email - Grapetask.co');
            });

            return response()->json(['status' => true, 'message' => 'Verification email sent successfully']);
        } catch (\Exception $e) {
            Log::error('Resend verification failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Failed to send verification email'], 500);
        }
    }

function loginWithGoogle(Request $request)
{
    try {
        // 1. Sab se pehle Email se user dhoondein (Kyunke email unique hoti hai)
        $user = Users::where('email', $request->email)->first();

        if ($user) {
            // Agar user pehle se maujood hai, tou sirf uski Google ID update karein (Account Link)
            $user->update([
                'google_id' => $request->google_id,
                'google_image' => $request->google_image 
            ]);
        } else {
            // Agar user bilkul naya hai, tou Naya Record banayein
            $user = new Users;

            // Google se aane walay full name ko first name aur last name mein split karein
            $nameParts = explode(' ', $request->name, 2);
            $user->fname = $nameParts[0] ?? '';
            $user->lname = $nameParts[1] ?? ''; // Agar last name nahi hai tou empty string save hogi

            // User name set karein taake aage ja kar error na aaye
            $user->user_name = strtolower($user->fname . $user->lname) . rand(9, 9999);

            $user->email = $request->email;
            
            // âœ… YAHAN PAR RANDOM PASSWORD SET KIYA HAI (Error 1364 Fix)
            $user->password = \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(16));

            $user->google_id = $request->google_id;
            $user->google_image = $request->google_image;
            $user->role = $request->role ?? 'user';
            $user->email_verify = 1; // Google users are pre-verified
            $user->total_bids = 50;

            // Referral code ki logic
            if ($request->referral_code) {
                $refUser = Users::where('referral_code', $request->referral_code)->first();
                if ($refUser) {
                    $user->reffered_by = $refUser->id;
                    $refUser->increment('total_bids', 50);
                }
            }

            $user->referral_code = $this->generateRandomString();
            $user->save();
        }

        // User ko Sanctum Token de dein
        $token = $user->createToken($user->email, ['*'], now()->addDays(30))->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login Successful',
            'data' => $user,
            'access_token' => $token,
            'expires_at' => now()->addDays(30)->toDateTimeString(),
            'requires_verification' => false,
            'email_verified' => true
        ], 200);

    } catch (\Exception $e) {
        return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
    }
}


// ==========================================
    // STEP 1: Send OTP to User's Email
    // ==========================================
    public function forgot_password(Request $request)
    {
        requestValidate($request, [
            'email' => 'required|email|exists:users,email',
        ]);

        $user = Users::where('email', $request->email)->first();
        
        if ($user) {
            // Purane OTPs delete karein
            PasswordReset::where('email', $request->email)->delete();
            
            // Naya 6-digit OTP generate karein
            $otp = rand(100000, 999999);

            PasswordReset::insert([
                'email' => $user->email,
                'token' => $otp, // Temporarily saving OTP in token column
                'created_at' => now()
            ]);

            // Email bhejein (Apni mailer setting ke hisaab se)
            Mail::send('mails.forgot-password', ['user' => $user, 'token' => $otp], function ($message) use ($user) {
                $message->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                $message->to($user->email, $user->fname . ' ' . $user->lname)->subject('Password Reset OTP - Grapetask.co');
            });

            return response()->json([
                'status' => true, 
                'message' => 'OTP has been sent to your email.'
            ]);
        }

        return response()->json(['status' => false, 'message' => "Email doesn't exist"], 404);
    }

    // ==========================================
    // STEP 2: Verify OTP and Generate Reset Token
    // ==========================================
    public function verify_reset_otp(Request $request)
    {
        requestValidate($request, [
            'email' => 'required|email',
            'otp' => 'required|integer',
        ]);

        // Check if Email and OTP match
        $passwordReset = PasswordReset::where('email', $request->email)
            ->where('token', $request->otp)
            ->first();

        if (!$passwordReset) {
            return response()->json(['status' => false, 'message' => 'Invalid OTP or Email.'], 400);
        }

        // OTP sahi hai, ab ek lamba secure string (token) generate karein
        $resetToken = \Illuminate\Support\Str::random(60);

        // Database mein us OTP ko hata kar yeh naya Token save kar dein
        PasswordReset::where('email', $request->email)->update([
            'token' => $resetToken
        ]);

        // Yeh token Frontend ko de dein taake wo next API mein bhej sake
        return response()->json([
            'status' => true, 
            'message' => 'OTP verified successfully.',
            'reset_token' => $resetToken
        ]);
    }

    // ==========================================
    // STEP 3: Set New Password using Reset Token
    // ==========================================
    public function set_new_password(Request $request)
    {
        requestValidate($request, [
            'email' => 'required|email',
            'reset_token' => 'required|string',
            'password' => 'required|min:6' // Frontend se password_confirmation bhi bhej sakte hain
        ]);

        // Check karein ke jo token laya hai wo database mein hai?
        $passwordReset = PasswordReset::where('email', $request->email)
            ->where('token', $request->reset_token)
            ->first();

        if (!$passwordReset) {
            return response()->json(['status' => false, 'message' => 'Invalid or expired reset token. Please request a new OTP.'], 400);
        }

        $user = Users::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'User not found.'], 404);
        }

        // Naya password hash karke save karein
        $user->password = Hash::make($request->password);
        $user->save();

        // Password reset hone ke baad record delete kar dein taake token dobara use na ho
        PasswordReset::where('email', $request->email)->delete();

        return response()->json([
            'status' => true, 
            'message' => 'Password has been reset successfully. You can login now.'
        ]);
    }

   public function otp_verify(Request $request)
    {
        // Yahan 'otp' ki jagah 'token' kar diya hai
        requestValidate($request, [
            'email' => 'required|email|exists:users,email',
            'token' => 'required|numeric' 
        ]);

        // Yahan bhi $request->otp ki jagah $request->token aayega
        $verifyRecord = PasswordReset::where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        // Baqi code waisa hi rahega...
        if (!$verifyRecord) {
            return response()->json([
                'status' => false, 
                'message' => 'Invalid or expired OTP.'
            ], 400);
        }

        $user = Users::where('email', $request->email)->first();

        if ($user) {
            $user->email_verify = 1;
            $user->save();

            PasswordReset::where('email', $request->email)->delete();

            return response()->json([
                'status' => true, 
                'message' => 'Email verified successfully. You can now access all features.',
                'data' => $user
            ], 200);
        }

        return response()->json(['status' => false, 'message' => 'User not found.'], 404);
    }

    function reset_password(Request $request)
    {
        requestValidate($request, [
            "password" => "required|min:6",
            "confirm_password" => "required|same:password"
        ]);

        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json(['status' => true, 'message' => 'Password Reset Successfully']);
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $user->tokens()->delete();
            return response()->json(['status' => true, 'message' => 'Logged out successfully']);
        }
        return response()->json(['status' => false, 'message' => 'Not authenticated'], 401);
    }

    // Check verification status
    public function checkVerificationStatus(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'status' => true,
            'email_verified' => (bool)$user->email_verify,
            'requires_verification' => !$user->email_verify,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->fname . ' ' . $user->lname
            ]
        ]);
    }

    // Category & SubCategory
    public function getCategories()
    {
        $categories = Category::with('subCategory')->get();
        return response([
            'status'     => true,
            'message'    => 'All categories',
            'categories' => $categories
        ], 200);
    }

    public function getSubCategories()
    {
        $categories = SubCategory::with('category')->get();
        return response([
            'status'     => true,
            'message'    => 'All subCategories',
            'subCategories' => $categories
        ], 200);
    }

    // Get Profile
    function profile(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'code' => 200,
            'status' => true,
            'message' => 'User Profile Information',
            'data' => $user,
            'email_verified' => (bool)$user->email_verify
        ]);
    }

// Get All Users (Freelancers) with Pagination and Search
function getAllUsers(Request $request)
{
    // 1. Pagination aur Search parameters get karein
    $perPage = $request->input('per_page', 25);
    $search = $request->input('search'); // Naya search input

    // 2. Query build karein
    $users = Users::where('role', 'expert/freelancer')
        // ðŸ‘‡ðŸ‘‡ðŸ‘‡ YAHAN SE SEARCH KA LOGIC SHURU ðŸ‘‡ðŸ‘‡ðŸ‘‡
        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                // âœ… Full Name (fname + lname), Individual Name aur Email se search
                $q->where(DB::raw("CONCAT(fname, ' ', lname)"), 'like', '%' . $search . '%')
                  ->orWhere('fname', 'like', '%' . $search . '%')
                  ->orWhere('lname', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%')
                  // Skill ke naam se bhi search karein
                  ->orWhereHas('skills', function ($skillQuery) use ($search) {
                      // ðŸ›‘ YAHAN FIX KIYA HAI: 'name' ko hata kar 'skill' kar diya hai. 
                      // Agar aapke DB mein iska naam 'skill_name' ya 'title' hai, to yahan change kar lein.
                      $skillQuery->where('skill', 'like', '%' . $search . '%'); 
                  });
            });
        })
        // ðŸ‘†ðŸ‘†ðŸ‘† SEARCH KA LOGIC KHATAM ðŸ‘†ðŸ‘†ðŸ‘†
        ->with(['skills', 'gigs.category', 'gigs.packages'])
        ->withCount([
            'orders as total_orders' => function ($q) {
                $q->whereColumn('orders.seller_id', 'users.id');
            },
            'orders as complete_orders' => function ($q) {
                $q->whereColumn('orders.seller_id', 'users.id')
                    ->where('status', 'Completed');
            },
            'orders as active_orders' => function ($q) {
                $q->whereColumn('orders.seller_id', 'users.id')
                    ->whereIn('status', ['active', 'Project Started', 'Delivered']);
            }
        ])
        ->orderBy('id', 'desc')
        ->paginate($perPage); 

    // 3. Paginated data par loop chalane ke liye 'through' ka use karein
    $users->through(function ($user) {
        $user->success_ratio = $user->total_orders > 0
            ? round(($user->complete_orders / $user->total_orders) * 100, 2)
            : 0;
        return $user;
    });

    return response()->json([
        "status" => true,
        "message" => 'User List Found Successfully',
        "data" => $users 
    ], 200);
}


    // Property related methods (unchanged)
    public function property()
    {
        $properties = Property::with('landlord')->get();
        if (count($properties) > 0) {
            return ['code' => 200, 'status' => true, 'message' => 'Landlord Properties', 'Properties' => $properties];
        }
        return ['code' => 404, 'status' => false, 'message' => 'No properties found'];
    }

    function addProperty(Request $request)
    {
        requestValidate($request, [
            "area_name" => "required",
            "number_of_rooms" => "required",
            "other_freture" => "required",
            "monthly_price" => "required",
            "phone" => "required",
            "advert_duration" => "required",
            "province" => "required",
            "district" => "required",
            "advert_duration2" => "required",
        ]);

        $user_id = auth()->user()->id;

        $property = new Property();
        $property->user_id = $user_id;
        $property->area_name = $request->area_name;
        $property->number_of_rooms = $request->number_of_rooms;
        $property->other_freture = $request->other_freture;
        $property->monthly_price = $request->monthly_price;
        $property->phone = $request->phone;
        $property->advert_duration = $request->advert_duration;
        $property->province = $request->province;
        $property->district = $request->district;
        $property->advert_duration2 = $request->advert_duration2;

        if ($request->file()) {
            $imageName = rand(9, 99999) . '.' . $request->image->extension();
            $request->image->move(public_path('uploads/property'), $imageName);
            $property->image = $imageName;
        }

        if ($property->save()) {
            return [
                'status' => true,
                'message' => 'Property created successfully',
                'data' => $property
            ];
        }

        return [
            'status' => false,
            'message' => 'Creation failed'
        ];
    }

    public function propertyList()
    {
        $propertyList = Property::where('user_id', auth()->user()->id)->with('landlord')->get();
        if ($propertyList->count() > 0) {
            return [
                'status' => true,
                'message' => 'User Property List',
                'data' => $propertyList
            ];
        }
        return response([
            'status' => true,
            'message' => 'You dont have any property yet'
        ], 200);
    }

    public function editProperty(Request $request)
    {
        requestValidate($request, [
            "property_id" => "required"
        ]);

        $property = Property::find($request->property_id);
        if ($property) {
            return [
                'status' => true,
                'message' => 'Property details',
                'data' => $property
            ];
        }
        return response(['status' => false, 'message' => 'Property not found'], 404);
    }

    public function updateProperty(Request $request)
    {
        $data = Property::where('id', $request->id)->update($request->except(['image']));

        if ($request->hasFile('image')) {
            $property = Property::find($request->id);
            $imageName = rand(9, 99999) . '.' . $request->image->extension();
            $request->image->move(public_path('uploads/property'), $imageName);
            $property->image = $imageName;
            $property->save();
        }

        if ($data) {
            $property = Property::where('id', $request->id)->first();
            return [
                'status' => true,
                'message' => 'Property updated successfully',
                'data' => $property
            ];
        }
        return response(['status' => false, 'message' => 'Update failed'], 400);
    }

    public function deleteProperty(Request $request)
    {
        requestValidate($request, [
            "property_id" => "required"
        ]);

        $property = Property::find($request->property_id);
        if ($property) {
            $property->delete();
            return [
                'status' => true,
                'message' => 'Property deleted successfully'
            ];
        }
        return response(['status' => false, 'message' => 'Property not found'], 404);
    }

    public function createJobInvitation(Request $request)
    {
        requestValidate($request, [
            "invited_to" => "required|exists:users,id"
        ]);

        // Check if user is verified
        $user = auth()->user();
        if (!$user->email_verify) {
            return response(['status' => false, 'message' => 'Please verify your email to send job invitations'], 403);
        }

        $job = new JobInvitation();
        $job->invited_by = $user->id;
        $job->invited_to = $request->invited_to;
        $job->save();

        $invitedUser = Users::find($request->invited_to);
        $data = [
            'from_name' => $user->fname . ' ' . $user->lname,
            'to_email' => $invitedUser->email,
            'to_name' => $invitedUser->fname . ' ' . $invitedUser->lname,
            'email_type' => 'job'
        ];

        Notification::send($invitedUser, new MyNotification($data));
        return response([
            'status' => true,
            'message' => 'Job Invitation has been Sent Successfully!'
        ], 200);
    }

    public function getJobInvitation(Request $request)
    {
        try {
            $invitations = JobInvitation::where('invited_to', auth()->user()->id)->with('business')->get();

            return response([
                'status' => true,
                'message' => 'Invitations Found Successfully!',
                'data' => $invitations
            ], 200);
        } catch (\Exception $e) {
            return response([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

public function getAllNotifications(Request $request)
    {
        try {
            $userId = $request->route('user_id') ?? auth()->id();

            if (!$userId) {
                return response(['status' => false, 'message' => 'User ID required'], 400);
            }

            // User find hoga, isme role check karne ki zero zaroorat hai. 
            $user = \App\Models\Users::find($userId);
            if (!$user) {
                return response(['status' => false, 'message' => 'User not found'], 404);
            }

            // Latest 15 notifications automatically is user ID ki aa jayengi
            $notifications = $user->notifications()->latest()->paginate(15);
            
            // Unread count aa jayega
            $unreadCount = $user->unreadNotifications()->count();

            return response([
                'status'  => true,
                'message' => 'Notifications fetched successfully!',
                'data'    => [
                    'notifications' => $notifications->items(),
                    'unread_count'  => $unreadCount,
                    'pagination'    => [
                        'total'        => $notifications->total(),
                        'current_page' => $notifications->currentPage(),
                        'last_page'    => $notifications->lastPage(),
                        'has_more'     => $notifications->hasMorePages()
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Fetch Notifications Error', ['error' => $e->getMessage()]);
            return response([
                'status'  => false,
                'message' => 'Failed to fetch notifications: ' . $e->getMessage()
            ], 500);
        }
    }
    
    
    
    
    
    
// ==========================================
    // 1. BUY BIDS FUNCTION (Custom public_html Path)
    // ==========================================
    public function buyBids(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'amount' => 'required|numeric|min:15',
            'payment_method' => 'required|string|in:bank_transfer,card,google_pay',
            'transfer_receipt' => 'required_if:payment_method,bank_transfer|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ]);

        $amount = $request->amount;
        $bidsPurchased = floor($amount / 15);

        if ($bidsPurchased < 1) {
            return response([
                "status" => false,
                "message" => "Insufficient amount to purchase any bids."
            ], 400);
        }

        $status = 'completed';
        $receiptDbUrl = null; 
        $localImagePath = null; 

        if ($request->payment_method === 'bank_transfer') {
            $status = 'pending_verification';
            if ($request->hasFile('transfer_receipt')) {
                
                // 1. Random Name Generate Kiya
                $imageName = rand(100000, 999999) . '_' . time() . '.' . $request->file('transfer_receipt')->extension();
                
                // 👇 2. YAHAN EXACT CUSTOM PATH SET KIYA HAI 👇
                // $_SERVER['DOCUMENT_ROOT'] automatically domain ka root uthayega (public_html/portal.grapetask.co)
                $destinationPath = $_SERVER['DOCUMENT_ROOT'] . '/uploads/bidsrecipts';

                // Agar $_SERVER fail ho tou aap base_path use kar sakte hain
                // $destinationPath = base_path('../public_html/portal.grapetask.co/uploads/bidsrecipts');

                // 3. File ko public_html mein bataye gaye folder mein move kiya
                $request->file('transfer_receipt')->move($destinationPath, $imageName);
                
                // 4. DB k liye Full URL
                $receiptDbUrl = url('uploads/bidsrecipts/' . $imageName);

                // 5. Telegram ko bhejne k liye server ka exact physical path
                $localImagePath = $destinationPath . '/' . $imageName;
            }
        }

        if ($status === 'completed') {
            $user->increment('total_bids', $bidsPurchased);
        }

        $bid = Bid::create([
            'user_id' => $user->id,
            'type' => 'earn',
            'amount' => $bidsPurchased,
            'reason' => 'bid_purchase',
            'payment_method' => $request->payment_method,
            'status' => $status,
            'receipt_path' => $receiptDbUrl, // Seedha URL DB me save hoga
            'paid_amount' => $amount
        ]);

        // 🔥 SEND TO BOTH ADMINS ON TELEGRAM
        if ($status === 'pending_verification' && $localImagePath) {
            $this->sendTelegramNotification($bid, $user, $localImagePath);
        }

        return response([
            "status" => true,
            "message" => "Your bid purchase request has been submitted!",
            "data" => [
                "bids_added" => $status === 'completed' ? $bidsPurchased : 0,
                "total_bids" => $user->total_bids,
                "purchase_status" => $status
            ]
        ], 200);
    }

    // ==========================================
    // 2. SEND NOTIFICATION TO 2 ADMINS
    // ==========================================
    private function sendTelegramNotification($bid, $user, $localImagePath)
    {
        try {
            // 👇 YAHAN APNA TOKEN AUR 2 ADMIN CHAT IDs DAALEIN 👇
            $botToken = "8774548895:AAFR_eBG9O6evmGjpyaHQ0rkGz4h1JYDKQM"; 
            $adminChatIds = [
                "8754383931", // Admin 1 ki Chat ID
                "5920449511"  // Admin 2 ki Chat ID
            ]; 

            $caption = "🔔 *New Bid Purchase Request*\n\n"
                     . "👤 *User:* {$user->user_name} ({$user->email})\n"
                     . "💳 *Paid Amount:* Rs. {$bid->paid_amount}\n"
                     . "🎟 *Requested Bids:* {$bid->amount}\n"
                     . "📦 *Current Balance:* {$user->total_bids} Bids\n"
                     . "📄 *Method:* " . strtoupper($bid->payment_method) . "\n"
                     . "🔗 *Receipt URL:* [View Receipt]({$bid->receipt_path})\n\n"
                     . "Please review the attached receipt and take action.";

            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '✅ Approve', 'callback_data' => 'approve_bid_' . $bid->id],
                        ['text' => '❌ Reject', 'callback_data' => 'reject_bid_' . $bid->id]
                    ]
                ]
            ];

            // API URL
            $url = "https://api.telegram.org/bot{$botToken}/sendPhoto";

            // Dono admins ko loop chala kar message bhejenge
            foreach ($adminChatIds as $chatId) {
                Http::attach(
                    'photo', file_get_contents($localImagePath), 'receipt.jpg' // Yahan direct localImagePath use kiya
                )->post($url, [
                    'chat_id' => $chatId,
                    'caption' => $caption,
                    'parse_mode' => 'Markdown',
                    'reply_markup' => json_encode($keyboard)
                ]);
            }
        } catch (\Exception $e) {
            \Log::error("APIController Telegram fail: " . $e->getMessage());
        }
    }

    // ==========================================
    // 3. TELEGRAM WEBHOOK (With Admin Authorization)
    // ==========================================
 // ==========================================
    // 3. TELEGRAM WEBHOOK (With Admin Authorization & User Notification)
    // ==========================================
// ==========================================
    // 3. TELEGRAM WEBHOOK (With Admin Authorization & User Notification)
    // ==========================================
    public function telegramWebhook(Request $request)
    {
        // 👇 YAHAN BHI SAME TOKEN AUR CHAT IDs DAALEIN 👇
        $botToken = "8774548895:AAFR_eBG9O6evmGjpyaHQ0rkGz4h1JYDKQM"; 
        $adminChatIds = [
            "8754383931", // Admin 1 ki Chat ID
            "5920449511"  // Admin 2 ki Chat ID
        ]; 

        $data = $request->all();

        if (isset($data['callback_query'])) {
            $callback = $data['callback_query'];
            $callbackId = $callback['id'];
            $clickerId = (string) $callback['from']['id']; // Jisne button dabaya uski ID
            $chatId = $callback['message']['chat']['id'];
            $messageId = $callback['message']['message_id'];
            $actionData = $callback['data']; 

            // 🛑 SECURITY CHECK: Agar click karne wala un 2 admins mein se nahi hai
            if (!in_array($clickerId, $adminChatIds)) {
                $this->answerTelegramCallback($callbackId, "⛔ You are not authorized to do this!", $botToken);
                return response('OK');
            }

            if (preg_match('/^(approve_bid|reject_bid)_(\d+)$/', $actionData, $matches)) {
                $action = $matches[1];
                $bidId = $matches[2];

                $bid = \App\Models\Bid::find($bidId);

                if (!$bid) {
                    $this->answerTelegramCallback($callbackId, "❌ Bid request not found!", $botToken);
                    return response('OK');
                }

                if ($bid->status !== 'pending_verification') {
                    $this->answerTelegramCallback($callbackId, "⚠️ This request is already processed.", $botToken);
                    return response('OK');
                }

                $user = \App\Models\Users::find($bid->user_id);
                $statusMessage = "";

                if ($action === 'approve_bid') {
                    $bid->update(['status' => 'completed']);
                    
                    // 👇 Increment ki jagah manual calculation ki gayi hai taake DB zaroor update ho
                    $bidsToAdd = (int) $bid->amount; 
                    $user->total_bids = $user->total_bids + $bidsToAdd;
                    $user->save();

                    $statusMessage = "✅ APPROVED by Admin";
                    $alertText = "Bid Approved Successfully! {$bidsToAdd} bids added.";

                    // 🔥 USER KO NOTIFICATION BHEJNE KI LOGIC (APPROVED) 🔥
                    $notifyData = [
                        'from_name'  => 'GrapeTask Team',
                        'to_email'   => $user->email,
                        'to_name'    => $user->fname . ' ' . $user->lname,
                        'email_type' => 'bid_approved',
                        'message'    => "Congratulations! Your request for {$bidsToAdd} bids has been approved and added to your account. Current balance: {$user->total_bids} bids."
                    ];
                    \Notification::send($user, new \App\Notifications\MyNotification($notifyData));

                } else {
                    $bid->update(['status' => 'rejected']);
                    $statusMessage = "❌ REJECTED by Admin";
                    $alertText = "Bid Request Rejected.";

                    // 🔥 USER KO NOTIFICATION BHEJNE KI LOGIC (REJECTED) 🔥
                    $notifyData = [
                        'from_name'  => 'GrapeTask Team',
                        'to_email'   => $user->email,
                        'to_name'    => $user->fname . ' ' . $user->lname,
                        'email_type' => 'bid_rejected',
                        'message'    => "We're sorry, but your payment receipt for {$bid->amount} bids was rejected. Please contact support if you think this is a mistake."
                    ];
                    \Notification::send($user, new \App\Notifications\MyNotification($notifyData));
                }

                // Telegram par popup alert show karega
                $this->answerTelegramCallback($callbackId, $alertText, $botToken);

                // Message ko update kar dega taake buttons gayab ho jayen
                $updatedCaption = $callback['message']['caption'] . "\n\n" . "🛑 *Status:* " . $statusMessage;
                \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$botToken}/editMessageCaption", [
                    'chat_id' => $chatId,
                    'message_id' => $messageId,
                    'caption' => $updatedCaption,
                    'parse_mode' => 'Markdown'
                ]);
            }
        }
        return response('OK', 200);
    }
    // ==========================================
    // 4. HELPER FOR CALLBACK POPUP
    // ==========================================
    private function answerTelegramCallback($callbackQueryId, $text, $botToken)
    {
        Http::post("https://api.telegram.org/bot{$botToken}/answerCallbackQuery", [
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
            'show_alert' => true 
        ]);
    }


// ==========================================
    // 4. BID HISTORY API FOR USER
    // ==========================================
    public function bidHistory(Request $request)
    {
        $user = auth()->user();

        // Get all bids purchased/earned by user
        $history = Bid::where('user_id', $user->id)
                      ->orderBy('created_at', 'desc')
                      ->get();

        return response([
            "status" => true,
            "message" => "Bid purchase history fetched successfully.",
            "data" => $history
        ], 200);
    }

    // Method: Approve Bids (admin only)
    public function bidsApprove(Request $request, Bid $bid)
    {
        if ($bid->status !== 'pending_verification') {
            return response([
                "status" => false,
                "message" => "Bid is not pending verification."
            ], 400);
        }

        $user = $bid->user;
        $user->increment('total_bids', $bid->amount);

        $bid->update(['status' => 'completed']);

        return response([
            "status" => true,
            "message" => "Bid approved successfully!",
            "data" => [
                "bids_added" => $bid->amount,
                "total_bids" => $user->total_bids
            ]
        ], 200);
    }
}
