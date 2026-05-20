<?php
use App\Http\Controllers\ClientStoryController;
use App\Http\Controllers\Admin\GigController as AdminGigController;
use App\Http\Controllers\APIController;
use App\Http\Controllers\GIgController;
use App\Http\Controllers\DraftGigController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\JobInvitationController;
use App\Http\Controllers\MessageController;
use App\Models\Category;
use App\Models\Order;
use App\Models\Rating;
use App\Models\SubCategory;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;
use BeyondCode\LaravelWebSockets\Facades\WebSocketsRouter;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\EscrowController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\Admin\BidController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\EarningController;
use App\Http\Controllers\WithdrawController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\SetbillingwallatController;
use App\Http\Controllers\Home\HomeGigController;
use App\Http\Controllers\SuccessStories\StoryApiController;
use App\Http\Controllers\GigStatsController;
use App\Http\Controllers\Api\DisputeController;
use App\Http\Controllers\LargeFileUploadController;
use App\Http\Controllers\BdExpertController;



/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
use App\Http\Controllers\Api\FileUploadController;

// Upload media route
Route::post('/upload-media', [FileUploadController::class, 'uploadMedia']);
Route::get('/messages/file/{path}', [MessageController::class, 'serveFileWithToken'])->where('path', '.*');
// auth check
Route::middleware('auth:sanctum')->get('/auth/validate', [APIController::class, 'validateToken']);

// Rate limiting for authentication routes
Route::middleware(['throttle:5,1'])->group(function () {
    Route::post('login', [APIController::class, 'login']);
    
    // 👇 YEH LINE ADD KAREIN 👇
    Route::post('loginWithGoogle', [APIController::class, 'loginWithGoogle']); 
    // 👆 YEH LINE ADD KAREIN 👆
    
    Route::post('register', [APIController::class, 'register']);

Route::post('/forgot-password', [APIController::class, 'forgot_password']);
Route::post('/verify-reset-otp', [APIController::class, 'verify_reset_otp']);
Route::post('/set-new-password', [APIController::class, 'set_new_password']);
    
    
    
    Route::post('user_reset_password', [APIController::class, 'user_reset_password']);
    Route::post('otp-verify', [APIController::class, 'otp_verify']);
    Route::post('phone-otp-verify', [APIController::class, 'phone_otp_verify']);
});




/************** Unauthenticate Routes  *****************/
// Category & SubCategory
Route::get('category', [APIController::class, 'getCategories']);
Route::get('subCategory', [APIController::class, 'getSubCategories']);
Route::get('category-wise-gigs', [GIgController::class, 'categoryWiseGigs']);
Route::get('rating-list', [RatingController::class, 'ratingList']);
Route::get('gig-detail/{id}', [GIgController::class, 'gigDetail']);

/************** home section gig view api   *****************/
Route::get('home-category-gigs', [HomeGigController::class, 'homeCategoryWiseGigs']);

// Webhook routes (no auth needed but should verify signatures)
Route::post('/backend/jazzcash/callback', [OrderController::class, 'jazzcashCallback']);
Route::post('/webhooks/escrow', [WebhookController::class, 'handleEscrowWebhook']);
Route::post('/escrow/webhook', [EscrowController::class, 'handleWebhook']);

// Authenticated Routes
Route::post('/refresh-token', [APIController::class, 'refreshToken'])->middleware('auth:sanctum');
Route::group(['middleware' => 'auth:sanctum'], function () {
Route::get('addcat', [APIController::class, 'add_categories']);


    Route::post('reset-password', [APIController::class, 'reset_password']);

    // User Profile
    Route::post('profile', [UserController::class, 'profile']);
    Route::post('update-profile', [UserController::class, 'updateProfile']);
    Route::post('change-password', [UserController::class, 'changePassword']);
    Route::get('login-detail', [UserController::class, 'loginDetail']);
Route::get('users/freelancer', [APIController::class, 'getAllUsers']);


    Route::get('send-otp', [UserController::class, 'sendOtp']);
    Route::post('verify-otp', [UserController::class, 'verifyOtp']);

    // Other Device Logout
    Route::post('agent-logout', [UserController::class, 'agentLogout']);


    Route::post('gig-overView', [GIgController::class, 'gigOverView']);
    Route::post('gig-package', [GIgController::class, 'gigPackage']);
    Route::post('gig-question', [GIgController::class, 'gigQuestion']);
    Route::post('gig-description', [GIgController::class, 'gigDescription']);
    Route::post('gig-requirement', [GIgController::class, 'gigRequirement']);
    Route::post('gig-gallery', [GIgController::class, 'gigGallery']);
    Route::post('gig-publish', [GIgController::class, 'gigPublish']);

    Route::get('gig-user', [GIgController::class, 'gigUser']);
    Route::get('user-gig-detail', [GIgController::class, 'userGigDetail']);
    Route::post('gig-delete/{id}', [GIgController::class, 'gigDelete']);

    // Update gig
    Route::post('update-gig-overView', [GIgController::class, 'updateGigOverView']);
    Route::post('update-gig-package', [GIgController::class, 'updateGigPackage']);
    Route::post('update-gig-question', [GIgController::class, 'updateGigQuestion']);
    Route::post('update-gig-description', [GIgController::class, 'updateGigDescription']);
    Route::post('update-gig-requirement', [GIgController::class, 'updateGigRequirement']);
    Route::post('update-gig-gallery', [GIgController::class, 'updateGigGallery']);
    Route::post('update-gig-publish', [GIgController::class, 'updateGigPublish']);

    Route::post('logout', [APIController::class, 'logout']);



    // draft gigi routes
    Route::get('/draft-gigs', [DraftGigController::class, 'index']);
    Route::post('/draft-gigs', [DraftGigController::class, 'store']);
    Route::post('/draft-gigs/auto-save', [DraftGigController::class, 'autoSave']);
    Route::get('/draft-gigs/{id}', [DraftGigController::class, 'show']);
    Route::delete('/draft-gigs/{id}', [DraftGigController::class, 'destroy']);
    Route::post('/draft-gigs/{id}/publish', [DraftGigController::class, 'publish']);


    // Seller ratings
    Route::post('seller-rating', [RatingController::class, 'sellerRating']);
    Route::get('seller-rating-list', [RatingController::class, 'sellerRatingList']);
    Route::get('user-rating', [RatingController::class, 'userRatingList']);
    Route::get('gig-rating', [RatingController::class, 'gigRatingList']);
    Route::get('order-rating', [RatingController::class, 'orderRatingList']);

    // Skills Add
    Route::post('skill', [UserController::class, 'skill']);
    Route::get('skill', [UserController::class, 'listSkill']);

// user stats and activities
    Route::get('/user/stats', [UserController::class, 'getUserStats']);
    Route::get('/user/activities', [UserController::class, 'getUserActivities']);


    // Orders API
    Route::post('order', [OrderController::class, 'orderCreate']);

     // routes/api.php
Route::post('/order/submit', [OrderController::class, 'submitOrder']);
Route::post('/order/mark-files-uploaded', [OrderController::class, 'markFilesUploaded']);
// routes/api.php
//Route::post('/order/upload-chunk', [OrderController::class, 'uploadChunk']);
Route::post('/order/upload-chunk', [LargeFileUploadController::class, 'newUploadChunk']);

Route::post('/order/upload-single-file', [OrderController::class, 'uploadSingleLargeFile'])->middleware('auth:sanctum'); // Or whichever middleware you use



  Route::post('order/complete', [OrderController::class, 'completeOrder']);
     Route::post('order/review', [OrderController::class, 'reviewSubmit']);

     Route::get('order', [OrderController::class, 'orderList']);
    Route::get('seller/order', [OrderController::class, 'sellerOrderList']);
    Route::get('bd/order', [OrderController::class, 'bdOrderList']);

    Route::get('client/order', [OrderController::class, 'clientOrderList']);
    Route::get('gig/order', [OrderController::class, 'gigOrderList']);
    Route::post('/order/approve-bd', [OrderController::class, 'bdApproveDelivery']);

    Route::post('/order/request-revision', [OrderController::class, 'requestRevision']);
    Route::post('/order/forward-revision', [OrderController::class, 'forwardRevisionToExpert']);
    Route::post('/order/dispute', [OrderController::class, 'disputeOrder']);
    Route::post('/order/cancel', [OrderController::class, 'cancelOrder']);
    Route::post('/order/resolve-dispute', [OrderController::class, 'resolveDispute']); // Admin only
    
    // Deadline Extension
    Route::post('/order/deadline-extension/request', [OrderController::class, 'requestDeadlineExtension']);
    Route::post('/order/deadline-extension/bd-approve', [OrderController::class, 'bdApproveDeadlineExtension']);
    Route::post('/order/deadline-extension/bd-reject', [OrderController::class, 'bdRejectDeadlineExtension']);
    Route::post('/order/deadline-extension/client-approve', [OrderController::class, 'clientApproveDeadlineExtension']);
    Route::post('/order/deadline-extension/client-reject', [OrderController::class, 'clientRejectDeadlineExtension']);

    // Portfolio
    Route::post('portfolio', [UserController::class, 'portfolioCreate']);
    Route::get('portfolio', [UserController::class, 'portfolioView']);

    // Buyer Request
    Route::post('buyer-request', [OrderController::class, 'buyerRequest']);
    Route::get('buyer-request', [OrderController::class, 'buyerRequestList']);
    Route::get('bd-buyer-request', [OrderController::class, 'bdBuyerRequestList']);

    Route::get('buyer-client-list', [OrderController::class, 'buyerClientList']);

    // Accept/Reject Offer
    Route::post('accept-offer', [OrderController::class, 'acceptOffer']);
    Route::post('reject-offer', [OrderController::class, 'rejectOffer']);

    // Offer Request
    Route::post('offer-request', [OrderController::class, 'offerRequest']);
    Route::get('offer-request', [OrderController::class, 'offerRequestList']);
    Route::get('buyer-offer-list', [OrderController::class, 'buyerOfferList']);
Route::post('assign-to-expert', [OrderController::class, 'AssignOrderToExpert']);


    // Business developers and experts
    Route::get('/experts', [OrderController::class, 'listExperts']);
    Route::get('/bds', [OrderController::class, 'listBds']);

    // Bids
    Route::post('/purchase-bids', [APIController::class, 'buyBids']);
    Route::get('/bids-history', [APIController::class, 'bidHistory']);

    Route::post('payment/google-pay', [PaymentController::class, 'googlePay']);


Route::post('job-invitation', [OrderController::class, 'JobInvitation']);


Route::get('expert/{expertId}/job-invitations', [JobInvitationController::class, 'getExpertJobInvitations']);


Route::post('job-invitations/{invitationId}/accept', 
    [OrderController::class, 'acceptJobInvitation']);

Route::post('expert/{expert_id}/job-invitations/{invitation_id}/reject', [App\Http\Controllers\OrderController::class, 'rejectJobInvitation']);


Route::get('notifications/{user_id}', [APIController::class, 'getAllNotifications']);

    Route::post('message/create', [MessageController::class, 'sendMessage']);
    Route::get('message/list', [MessageController::class, 'getMessages']);

    Route::post('/messages', [MessageController::class, 'send'])->name('messages');
    Route::get('/messages', [MessageController::class, 'fetch']);
    Route::delete('/messages', [MessageController::class, 'delete']);
    Route::post('/messages/clear', [MessageController::class, 'clearChat']);


    Route::post('/messages/typing', [MessageController::class, 'typing']);
    Route::post('/messages/mark-read', [MessageController::class, 'markAsRead']);


    Route::post('/chat/online', [MessageController::class, 'setOnline']);
    Route::post('/chat/offline', [MessageController::class, 'setOffline']);
    Route::get('/chat/online-status', [MessageController::class, 'getOnlineStatus']);
    Route::post('/call-flags', [MessageController::class, 'logCallFlag']);


    Route::get('/conversations', [ConversationController::class, 'index']);
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show']);
    Route::post('/conversations', [ConversationController::class, 'store']);
    Route::patch('/conversations/{conversation}/read', [ConversationController::class, 'markAsRead']);

    Route::post('/conversations/{conversationId}/typing', function (Request $request, $conversationId) {
        $user = Auth::user();
        broadcast(new UserTypingEvent($conversationId, $user->id, $request->isTyping))->toOthers();
        return response()->json(['success' => true]);
    });

    // SECURE FILE ACCESS - FIXED VERSION
    Route::get('/storage/messages/{path}', [MessageController::class, 'download'])
        ->where('path', '.*');

    // Escrow routes
    Route::post('/escrow/create', [EscrowController::class, 'createEscrowTransaction']);
    Route::post('/escrow/{escrowId}/release', [EscrowController::class, 'releaseFunds']);
    Route::get('/escrow/project/{projectId}/status', [EscrowController::class, 'getEscrowStatus']);

    Route::post('/checkout', [PaymentController::class, 'jazzCashPay']);


});


Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    // USERS
    Route::get('admin/users', [AdminUserController::class, 'index']);
    Route::put('admin/user/{id}/status', [AdminUserController::class, 'updateUserStatus']);
    Route::put('admin/users/{user}/role', [AdminUserController::class, 'updateRole']);

    // ORDERS
    Route::post('admin/orders/{id}/verify-payment', [OrderController::class, 'verifyPayment']);
    Route::apiResource('admin/orders', OrderController::class);

    // BIDS
    Route::prefix('admin/bid-payments')->group(function () {
        Route::get('/', [BidController::class, 'index']);
        Route::post('/{id}/approve', [BidController::class, 'approve']);
        Route::post('/{id}/reject', [BidController::class, 'reject']);
    });

    // BLOGS
    Route::apiResource('admin/blogs', BlogController::class);

    // WITHDRAWALS
    Route::get('admin/withdrawals', [WithdrawController::class, 'adminIndex']);
    Route::put('admin/withdrawals/{id}/approve', [WithdrawController::class, 'adminApprove']);
    Route::put('admin/withdrawals/{id}/reject', [WithdrawController::class, 'adminReject']);
});

// Add these routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/earnings/summary', [EarningController::class, 'summary']);
    Route::get('/earnings/monthly', [EarningController::class, 'monthly']);



    // Withdrawal routes
    Route::post('/withdraw/request', [WithdrawController::class, 'submitRequest']);
    Route::get('/withdraw/history', [WithdrawController::class, 'getHistory']);
    Route::put('/withdraw/cancel/{id}', [WithdrawController::class, 'cancelRequest']);



});

// SECURE FILE ACCESS ROUTE - COMPLETELY REWRITTEN FOR SECURITY
Route::middleware(['auth:sanctum'])->get('/files/{folder}/{filename}', function ($folder, $filename) {
    // Define allowed folders - WHITELIST APPROACH
    $allowedFolders = [
        'messages',
        'portfolios',
        'gigs',
        'profiles',
        'uploads',
        'bank_receipts',
        'bid_receipt',
        'order-deliveries'
    ];

    // Check if folder is allowed
    if (!in_array($folder, $allowedFolders)) {
        return response()->json(['error' => 'Access denied to this folder'], 403);
    }

    // Sanitize filename - remove any path traversal attempts
    $filename = basename($filename);

    // Build secure path
    $path = storage_path("app/public/{$folder}/{$filename}");

    // Ensure the resolved path is still within allowed directory
    $realPath = realpath($path);
    $allowedPath = realpath(storage_path("app/public/{$folder}"));

    if (!$realPath || !$allowedPath || strpos($realPath, $allowedPath) !== 0) {
        return response()->json(['error' => 'Invalid file path'], 403);
    }

    // Check if file exists and is actually a file
    if (!file_exists($path) || !is_file($path)) {
        return response()->json(['error' => 'File not found'], 404);
    }

    // Additional authorization check - ensure user has permission to access this file
    $user = auth()->user();

    // Example: Check if user owns the file or has permission
    // You should implement your own authorization logic here
    if (!$user) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    // Get file info
    $fileContents = file_get_contents($path);
    $mimeType = mime_content_type($path);

    return response($fileContents, 200)->header('Content-Type', $mimeType);
})->where(['folder' => '[a-zA-Z0-9_-]+', 'filename' => '[a-zA-Z0-9._-]+']);







Route::middleware('auth:sanctum')->group(function () {
    Route::post('/save-payout-method', [SetbillingwallatController::class, 'savePayoutMethod']);
    Route::get('/get-payout-method', [SetbillingwallatController::class, 'getPayoutMethod']);
    Route::post('/update-payout-method', [SetbillingwallatController::class, 'updatePayoutMethod']);
    Route::post('/delete-payout-method', [SetbillingwallatController::class, 'deletePayoutMethod']);
});



use App\Http\Controllers\NotificationController;
 
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications',                NotificationController::class . '@index');
    Route::get('/notifications/unread-count',   NotificationController::class . '@unreadCount');
    Route::post('/notifications/{id}/read',     NotificationController::class . '@markAsRead');
    Route::post('/notifications/read-all',      NotificationController::class . '@markAllAsRead');
});


use App\Http\Controllers\UserHistoryController;
use App\Http\Controllers\ReferralHistoryController;
// Auth middleware (Sanctum ya Passport jo aap use kar rahe hain)
Route::middleware('auth:sanctum')->group(function () {
    

    
    // History fetch karne ka route
    Route::get('/user/history', [UserHistoryController::class, 'index']);
    
    Route::get('/user/referrals', [ReferralHistoryController::class, 'index']);

});




Route::middleware('auth:sanctum')->group(function () {
    Route::post('/submit-full-onboarding', [OnboardingController::class, 'submitFullOnboarding']);
    Route::get('/get-user-onboarding', [OnboardingController::class, 'getUserOnboardingData']);
  Route::get('/user/check-onboarding', [OnboardingController::class, 'checkOnboardingStatus']);
});





Route::post('/gigs/track-click', [GigStatsController::class, 'trackClick']);
Route::post('/gigs/track-impressions', [GigStatsController::class, 'trackImpressions']);
Route::post('/gigs/toggle-like', [GigStatsController::class, 'toggleLike']);


Route::post('/gig/stats', [GigStatsController::class, 'getGigStats']);



Route::get('/client-stories', [ClientStoryController::class, 'index']);
Route::get('/client-stories/{id}', [ClientStoryController::class, 'show']);
Route::post('/client-stories/{id}/comment', [ClientStoryController::class, 'storeComment']);
Route::post('/client-stories/{id}/like', [ClientStoryController::class, 'toggleLike']);



Route::get('/success-stories',                     [StoryApiController::class, 'index']);
Route::get('/success-stories/{id}',                [StoryApiController::class, 'show']);
Route::post('/success-stories/{id}/comment',       [StoryApiController::class, 'storeComment']);
Route::post('/success-stories/{id}/like',          [StoryApiController::class, 'toggleLike']);




Route::middleware('auth:sanctum')->group(function () {
    Route::get('/disputes/list', [DisputeController::class, 'index']);
    Route::post('/disputes/create', [DisputeController::class, 'store']);
    Route::get('/disputes/show/{id}', [DisputeController::class, 'show']);
    Route::post('/disputes/reply/{id}', [DisputeController::class, 'sendReply']);
    Route::post('/disputes/resolve/{id}', [DisputeController::class, 'resolveDispute']);
    Route::post('/disputes/propose-cancellation/{id}', [DisputeController::class, 'proposeCancellation']);
    Route::post('/disputes/vote/{id}', [DisputeController::class, 'submitVote']);
    Route::post('/disputes/request-refund/{id}', [DisputeController::class, 'requestRefund']);
    Route::post('/disputes/approve-refund/{id}', [DisputeController::class, 'approveRefund']);
    Route::post('/disputes/decline-refund/{id}', [DisputeController::class, 'declineRefund']);
});



Route::post('/telegram/webhook', [\App\Http\Controllers\WithdrawController::class, 'handleTelegramWebhook']);
Route::post('/telegram-webhook', [APIController::class, 'telegramWebhook']);


// Protect these routes with your authentication middleware (e.g., 'auth:sanctum' or 'auth:api')
Route::middleware('auth:sanctum')->group(function () {

    // BD Endpoints
    Route::prefix('bd')->group(function () {
        Route::post('/tasks/create', [BdExpertController::class, 'createBdTask']);
        Route::get('/tasks', [BdExpertController::class, 'getBdTasks']);
        Route::get('/proposals/received', [BdExpertController::class, 'getReceivedProposals']);
        Route::post('/proposals/action', [BdExpertController::class, 'proposalAction']);
    });

    // Expert Endpoints
    Route::prefix('expert')->group(function () {
        Route::get('/bd-tasks', [BdExpertController::class, 'getExpertTasks']);
        Route::post('/bd-tasks/proposal', [BdExpertController::class, 'submitProposal']);
        Route::get('/bd-tasks/history', [BdExpertController::class, 'getExpertProposalsHistory']);
    });

});


Route::post('/check-username', [App\Http\Controllers\OnboardingController::class, 'checkUsername']);
