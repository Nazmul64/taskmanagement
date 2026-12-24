<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KycApiController;
use App\Http\Controllers\Api\SettingsApiController;
use App\Http\Controllers\Api\SupportApiController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Modules\Referral\Http\Controllers\Api\ReferralApiController;
use App\Modules\Subscription\Http\Controllers\Api\SubscriptionApiController;
use App\Modules\Task\Http\Controllers\Api\ClientAndLeaderboardApiController;
use App\Modules\Task\Http\Controllers\Api\TaskApiController;
use App\Modules\Wallet\Http\Controllers\Api\WalletApiController;
use Illuminate\Support\Facades\Route;

// Public Authentication, Countries, Dynamic Plans, Payment Methods & Site Settings
Route::get('/countries', [AuthController::class, 'countries']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/forgot-password', [PasswordResetController::class, 'apiForgot']);
Route::post('/auth/reset-password', [PasswordResetController::class, 'apiReset']);
Route::get('/subscriptions/plans', [SubscriptionApiController::class, 'plans']);
Route::get('/payment-methods', [WalletApiController::class, 'paymentMethods']);
Route::get('/settings', [SettingsApiController::class, 'show']);
Route::get('/privacy-policy', [SettingsApiController::class, 'privacyPolicy']);
Route::get('/sliders', [SettingsApiController::class, 'sliders']);
Route::get('/notices', [SettingsApiController::class, 'notices']);
Route::get('/support/channels', [SupportApiController::class, 'channels']);
Route::post('/v1/referral/validate-code', [ReferralApiController::class, 'validateCode']);
Route::get('/v1/referral/levels', [ReferralApiController::class, 'levels']);

Route::middleware(['auth:sanctum', 'not_blocked'])->group(function () {
    // Auth, Profile Picture & KYC Verification
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/delete-account', [AuthController::class, 'deleteAccount']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/kyc', [KycApiController::class, 'index']);
    Route::post('/kyc', [KycApiController::class, 'store']);
    Route::get('/support/messages', [SupportApiController::class, 'messages']);
    Route::post('/support/messages', [SupportApiController::class, 'send']);

    // User Dashboard (Dynamic Single Source of Truth)
    Route::get('/dashboard', [TaskApiController::class, 'dashboard']);

    // Subscription Module API
    Route::prefix('subscriptions')->group(function () {
        Route::get('/current', [SubscriptionApiController::class, 'current']);
        Route::post('/purchase', [SubscriptionApiController::class, 'purchase']);
        Route::post('/purchase-wallet', [SubscriptionApiController::class, 'purchaseWithWallet']);
        Route::get('/history', [SubscriptionApiController::class, 'history']);
    });

    // Notifications
    Route::get('/notifications', [SubscriptionApiController::class, 'notifications']);
    Route::post('/notifications/{notification}/read', [SubscriptionApiController::class, 'markNotificationRead']);

    // Task Module API
    Route::get('/task-categories', [TaskApiController::class, 'categories']);
    Route::get('/tasks', [TaskApiController::class, 'index']);
    Route::get('/tasks/{task}', [TaskApiController::class, 'show']);
    Route::post('/tasks/{task}/start', [TaskApiController::class, 'start']);
    Route::post('/tasks/{task}/ad-click', [TaskApiController::class, 'adClick']);
    Route::post('/tasks/{task}/submit', [TaskApiController::class, 'submit']);

    // Submissions
    Route::get('/submissions', [TaskApiController::class, 'mySubmissions']);
    Route::post('/submissions/{submission}/resubmit', [TaskApiController::class, 'resubmit']);

    // Wallet Module API (Balance, Deposit, Withdraw)
    Route::get('/wallet', [WalletApiController::class, 'summary']);
    Route::post('/wallet/deposit', [WalletApiController::class, 'deposit']);
    Route::post('/wallet/withdraw', [WalletApiController::class, 'withdraw']);

    // Multi-Level Referral API (v1)
    Route::prefix('v1/referral')->group(function () {
        Route::get('/dashboard', [ReferralApiController::class, 'dashboard']);
        Route::get('/code', [ReferralApiController::class, 'code']);
        Route::get('/link', [ReferralApiController::class, 'link']);
        Route::get('/network', [ReferralApiController::class, 'network']);
        Route::get('/commissions', [ReferralApiController::class, 'commissions']);
        Route::get('/commissions/summary', [ReferralApiController::class, 'summary']);
        Route::get('/levels', [ReferralApiController::class, 'levels']);
        Route::post('/share', [ReferralApiController::class, 'share']);
    });

    // Leaderboard & Client Job Posting API
    Route::get('/leaderboard', [ClientAndLeaderboardApiController::class, 'leaderboard']);
    Route::prefix('client')->group(function () {
        Route::get('/dashboard', [ClientAndLeaderboardApiController::class, 'clientDashboard']);
        Route::get('/job-meta', [ClientAndLeaderboardApiController::class, 'jobMeta']);
        Route::get('/jobs', [ClientAndLeaderboardApiController::class, 'myJobs']);
        Route::post('/jobs', [ClientAndLeaderboardApiController::class, 'postJob']);
    });

    // Social Community: Posts (Like/Comment/Share), Friend Requests, Block & User-to-User Live Chat
    Route::prefix('social')->group(function () {
        Route::get('/posts', [\App\Http\Controllers\Api\SocialApiController::class, 'posts']);
        Route::post('/posts', [\App\Http\Controllers\Api\SocialApiController::class, 'createPost']);
        Route::post('/posts/{post}/update', [\App\Http\Controllers\Api\SocialApiController::class, 'updatePost']);
        Route::delete('/posts/{post}', [\App\Http\Controllers\Api\SocialApiController::class, 'deletePost']);
        Route::post('/posts/{post}/like', [\App\Http\Controllers\Api\SocialApiController::class, 'toggleLike']);
        Route::get('/posts/{post}/comments', [\App\Http\Controllers\Api\SocialApiController::class, 'comments']);
        Route::post('/posts/{post}/comments', [\App\Http\Controllers\Api\SocialApiController::class, 'addComment']);
        Route::put('/comments/{comment}', [\App\Http\Controllers\Api\SocialApiController::class, 'updateComment']);
        Route::delete('/comments/{comment}', [\App\Http\Controllers\Api\SocialApiController::class, 'deleteComment']);
        Route::post('/posts/{post}/share', [\App\Http\Controllers\Api\SocialApiController::class, 'sharePost']);
        Route::post('/posts/{post}/report', [\App\Http\Controllers\Api\SocialApiController::class, 'reportPost']);

        Route::get('/friends', [\App\Http\Controllers\Api\SocialApiController::class, 'friendsOverview']);
        Route::post('/friends/request/{user}', [\App\Http\Controllers\Api\SocialApiController::class, 'sendFriendRequest']);
        Route::post('/friends/accept/{friendship}', [\App\Http\Controllers\Api\SocialApiController::class, 'acceptFriendRequest']);
        Route::post('/friends/reject/{friendship}', [\App\Http\Controllers\Api\SocialApiController::class, 'rejectFriendRequest']);
        Route::delete('/friends/{user}', [\App\Http\Controllers\Api\SocialApiController::class, 'unfriend']);

        Route::post('/block/{user}', [\App\Http\Controllers\Api\SocialApiController::class, 'blockUser']);
        Route::delete('/block/{user}', [\App\Http\Controllers\Api\SocialApiController::class, 'unblockUser']);

        Route::get('/chat/{user}', [\App\Http\Controllers\Api\SocialApiController::class, 'chatMessages']);
        Route::post('/chat/{user}', [\App\Http\Controllers\Api\SocialApiController::class, 'sendChatMessage']);
    });
});
