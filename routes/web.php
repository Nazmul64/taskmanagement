<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\KycAdminController;
use App\Http\Controllers\Admin\NoticeAdminController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SliderAdminController;
use App\Http\Controllers\Admin\SupportAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Web\ClientPortalController;
use App\Http\Controllers\Web\CustomerAuthController;
use App\Http\Controllers\Web\CustomerDashboardController;
use App\Http\Controllers\Web\CustomerKycController;
use App\Http\Controllers\Web\CustomerProfileController;
use App\Http\Controllers\Web\CustomerReferralController;
use App\Http\Controllers\Web\CustomerSubmissionController;
use App\Http\Controllers\Web\CustomerSubscriptionController;
use App\Http\Controllers\Web\CustomerSupportController;
use App\Http\Controllers\Web\CustomerTaskController;
use App\Http\Controllers\Web\CustomerWalletController;
use App\Http\Controllers\Web\LeaderboardController;
use App\Modules\Audit\Http\Controllers\Admin\AuditLogController;
use App\Modules\Referral\Http\Controllers\Admin\ReferralAdminController;
use App\Modules\Subscription\Http\Controllers\Admin\SubscriptionPlanController;
use App\Modules\Subscription\Http\Controllers\Admin\UserSubscriptionController;
use App\Modules\Task\Http\Controllers\Admin\TaskCategoryController;
use App\Modules\Task\Http\Controllers\Admin\TaskController;
use App\Modules\Task\Http\Controllers\Admin\TaskSubmissionReviewController;
use App\Modules\Wallet\Http\Controllers\Admin\PaymentMethodAdminController;
use App\Modules\Wallet\Http\Controllers\Admin\WalletAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/privacy-policy', fn () => view('legal.privacy'))->name('legal.privacy');
Route::get('/account-deletion', fn () => view('legal.account_deletion'))->name('legal.account_deletion');

// Serve legacy storage/app/public files even when public/storage symlink is missing on shared hosting
Route::get('/storage/{path}', function (string $path) {
    $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');
    $full = storage_path('app/public/'.$clean);
    if (! is_file($full)) {
        abort(404);
    }

    return response()->file($full, [
        'Access-Control-Allow-Origin' => '*',
        'Cache-Control' => 'public, max-age=2592000',
    ]);
})->where('path', '.*');

// Public Customer Website, Referral Short Link & Authentication
Route::get('/', [CustomerAuthController::class, 'landing'])->name('home');
Route::get('/ref/{code}', [CustomerAuthController::class, 'referralRedirect'])->name('referral.redirect');
Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [CustomerAuthController::class, 'login'])->name('login.submit');
Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
Route::post('/register', [CustomerAuthController::class, 'register'])->name('register.submit');
Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.forgot');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetCode'])->name('password.forgot.send');
Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])->name('password.reset.form');
Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.reset.submit');

// Authenticated Customer Portal (Same features & Single Source of Truth as Mobile App)
Route::middleware(['auth', 'not_blocked'])->group(function () {
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('customer.dashboard');

    // Subscriptions & Packages
    Route::get('/subscriptions', [CustomerSubscriptionController::class, 'index'])->name('customer.subscriptions.index');
    Route::post('/subscriptions/purchase', [CustomerSubscriptionController::class, 'purchase'])->name('customer.subscriptions.purchase');
    Route::post('/subscriptions/purchase-wallet', [CustomerSubscriptionController::class, 'purchaseWithWallet'])->name('customer.subscriptions.purchase_wallet');
    Route::get('/subscriptions/history', [CustomerSubscriptionController::class, 'history'])->name('customer.subscriptions.history');

    // Notifications
    Route::get('/notifications', [CustomerSubscriptionController::class, 'notifications'])->name('customer.notifications.index');
    Route::post('/notifications/{notification}/read', [CustomerSubscriptionController::class, 'markNotificationRead'])->name('customer.notifications.read');
    Route::post('/notifications/read-all', [CustomerSubscriptionController::class, 'markAllNotificationsRead'])->name('customer.notifications.read_all');

    // Tasks & Evidence Submission
    Route::get('/tasks', [CustomerTaskController::class, 'index'])->name('customer.tasks.index');
    Route::get('/tasks/{task}', [CustomerTaskController::class, 'show'])->name('customer.tasks.show');
    Route::post('/tasks/{task}/start', [CustomerTaskController::class, 'start'])->name('customer.tasks.start');
    Route::post('/tasks/{task}/ad-click', [CustomerTaskController::class, 'adClick'])->name('customer.tasks.ad_click');
    Route::post('/tasks/{task}/submit', [CustomerTaskController::class, 'submit'])->name('customer.tasks.submit');

    // My Submissions & Resubmission
    Route::get('/submissions', [CustomerSubmissionController::class, 'index'])->name('customer.submissions.index');
    Route::post('/submissions/{submission}/resubmit', [CustomerSubmissionController::class, 'resubmit'])->name('customer.submissions.resubmit');

    // Wallet, Dedicated Deposit/Withdraw Pages & Statement
    Route::get('/wallet', [CustomerWalletController::class, 'index'])->name('customer.wallet.index');
    Route::get('/wallet/deposit', [CustomerWalletController::class, 'depositPage'])->name('customer.wallet.deposit_page');
    Route::get('/wallet/withdraw', [CustomerWalletController::class, 'withdrawPage'])->name('customer.wallet.withdraw_page');
    Route::get('/wallet/statement', [CustomerWalletController::class, 'statement'])->name('customer.wallet.statement');
    Route::get('/wallet/statement/export', [CustomerWalletController::class, 'exportStatementCsv'])->name('customer.wallet.statement.export');
    Route::post('/wallet/deposit', [CustomerWalletController::class, 'deposit'])->name('customer.wallet.deposit');
    Route::post('/wallet/withdraw', [CustomerWalletController::class, 'withdraw'])->name('customer.wallet.withdraw');

    // Multi-Level Referral Portal, Profile & Leaderboard
    Route::get('/referral', [CustomerReferralController::class, 'index'])->name('customer.referral.index');
    Route::get('/profile', [CustomerProfileController::class, 'index'])->name('customer.profile.index');
    Route::post('/profile', [CustomerProfileController::class, 'update'])->name('customer.profile.update');
    Route::delete('/profile/account', [CustomerProfileController::class, 'deleteAccount'])->name('customer.profile.delete_account');
    Route::get('/kyc', [CustomerKycController::class, 'index'])->name('customer.kyc.index');
    Route::post('/kyc', [CustomerKycController::class, 'store'])->name('customer.kyc.store');
    Route::get('/support', [CustomerSupportController::class, 'index'])->name('customer.support.index');
    Route::get('/support/messages', [CustomerSupportController::class, 'messages'])->name('customer.support.messages');
    Route::post('/support/messages', [CustomerSupportController::class, 'send'])->name('customer.support.send');
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('customer.leaderboard.index');

    // Client Mode (Post Micro-Jobs using Wallet Balance)
    Route::prefix('client')->name('customer.client.')->group(function () {
        Route::get('/dashboard', [ClientPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/jobs', [ClientPortalController::class, 'jobs'])->name('jobs');
        Route::get('/jobs/create', [ClientPortalController::class, 'create'])->name('jobs.create');
        Route::post('/jobs', [ClientPortalController::class, 'store'])->name('jobs.store');
    });

    // Social Community: Posts (Like/Comment/Share), Friend Requests, Block & User-to-User Live Chat
    Route::prefix('community')->name('customer.social.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Web\CustomerSocialController::class, 'feed'])->name('feed');
        Route::post('/posts', [\App\Http\Controllers\Web\CustomerSocialController::class, 'createPost'])->name('posts.create');
        Route::put('/posts/{post}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'updatePost'])->name('posts.update');
        Route::delete('/posts/{post}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'deletePost'])->name('posts.delete');
        Route::post('/posts/{post}/like', [\App\Http\Controllers\Web\CustomerSocialController::class, 'toggleLike'])->name('posts.like');
        Route::post('/posts/{post}/comment', [\App\Http\Controllers\Web\CustomerSocialController::class, 'addComment'])->name('posts.comment');
        Route::put('/comments/{comment}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'updateComment'])->name('comments.update');
        Route::delete('/comments/{comment}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'deleteComment'])->name('comments.delete');
        Route::post('/posts/{post}/share', [\App\Http\Controllers\Web\CustomerSocialController::class, 'sharePost'])->name('posts.share');
        Route::post('/posts/{post}/report', [\App\Http\Controllers\Web\CustomerSocialController::class, 'reportPost'])->name('posts.report');

        Route::get('/friends', [\App\Http\Controllers\Web\CustomerSocialController::class, 'friends'])->name('friends');
        Route::post('/friends/request/{user}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'sendFriendRequest'])->name('friends.request');
        Route::post('/friends/accept/{friendship}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'acceptFriendRequest'])->name('friends.accept');
        Route::post('/friends/reject/{friendship}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'rejectFriendRequest'])->name('friends.reject');
        Route::delete('/friends/{user}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'unfriend'])->name('friends.unfriend');

        Route::post('/block/{user}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'blockUser'])->name('block');
        Route::delete('/block/{user}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'unblockUser'])->name('unblock');

        Route::get('/chat/{user}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'chat'])->name('chat');
        Route::get('/chat/{user}/poll', [\App\Http\Controllers\Web\CustomerSocialController::class, 'chatPoll'])->name('chat.poll');
        Route::post('/chat/{user}', [\App\Http\Controllers\Web\CustomerSocialController::class, 'sendChat'])->name('chat.send');
    });
});

// Admin Panel
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::get('/forgot-password', [PasswordResetController::class, 'showAdminForgotForm'])->name('password.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendAdminResetCode'])->name('password.forgot.send');
    Route::get('/reset-password', [PasswordResetController::class, 'showAdminResetForm'])->name('password.reset.form');
    Route::post('/reset-password', [PasswordResetController::class, 'resetAdminPassword'])->name('password.reset.submit');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Subscription Module — Dynamic Packages
        Route::resource('plans', SubscriptionPlanController::class)->except(['show']);
        Route::post('plans/{plan}/toggle-status', [SubscriptionPlanController::class, 'toggleStatus'])->name('plans.toggle');
        Route::post('plans/{plan}/reorder', [SubscriptionPlanController::class, 'reorder'])->name('plans.reorder');

        // Subscription Module — User Subscriptions & Payments
        Route::get('subscriptions', [UserSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('subscriptions/grant', [UserSubscriptionController::class, 'grant'])->name('subscriptions.grant');
        Route::post('subscriptions/payments/{payment}/verify', [UserSubscriptionController::class, 'verifyPayment'])->name('subscriptions.payments.verify');
        Route::post('subscriptions/payments/{payment}/reject', [UserSubscriptionController::class, 'rejectPayment'])->name('subscriptions.payments.reject');
        Route::post('subscriptions/{subscription}/extend', [UserSubscriptionController::class, 'extend'])->name('subscriptions.extend');
        Route::post('subscriptions/{subscription}/suspend', [UserSubscriptionController::class, 'suspend'])->name('subscriptions.suspend');
        Route::post('subscriptions/{subscription}/resume', [UserSubscriptionController::class, 'resume'])->name('subscriptions.resume');

        // Task Module — Categories, Subcategories & Tasks
        Route::get('task-categories', [TaskCategoryController::class, 'index'])->name('categories.index');
        Route::post('task-categories', [TaskCategoryController::class, 'store'])->name('categories.store');
        Route::put('task-categories/{category}', [TaskCategoryController::class, 'update'])->name('categories.update');
        Route::delete('task-categories/{category}', [TaskCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('task-subcategories', [TaskCategoryController::class, 'subcategories'])->name('subcategories.index');
        Route::post('task-subcategories', [TaskCategoryController::class, 'storeSubcategory'])->name('subcategories.store');
        Route::put('task-subcategories/{category}', [TaskCategoryController::class, 'updateSubcategory'])->name('subcategories.update');
        Route::delete('task-subcategories/{category}', [TaskCategoryController::class, 'destroySubcategory'])->name('subcategories.destroy');

        Route::resource('tasks', TaskController::class)->except(['show']);
        Route::post('tasks/{task}/reorder', [TaskController::class, 'reorder'])->name('tasks.reorder');
        Route::post('tasks/{task}/client-approve', [TaskController::class, 'approveClientJob'])->name('tasks.client.approve');
        Route::post('tasks/{task}/client-reject', [TaskController::class, 'rejectClientJob'])->name('tasks.client.reject');

        // Task Module — Submissions Review
        Route::get('submissions', [TaskSubmissionReviewController::class, 'index'])->name('submissions.index');
        Route::post('submissions/bulk-delete-approved', [TaskSubmissionReviewController::class, 'bulkDeleteApproved'])->name('submissions.bulk_delete_approved');
        Route::get('submissions/{submission}', [TaskSubmissionReviewController::class, 'show'])->name('submissions.show');
        Route::post('submissions/{submission}/under-review', [TaskSubmissionReviewController::class, 'markUnderReview'])->name('submissions.under_review');
        Route::post('submissions/{submission}/approve', [TaskSubmissionReviewController::class, 'approve'])->name('submissions.approve');
        Route::post('submissions/{submission}/reject', [TaskSubmissionReviewController::class, 'reject'])->name('submissions.reject');
        Route::post('submissions/{submission}/resubmit', [TaskSubmissionReviewController::class, 'requestResubmission'])->name('submissions.resubmit');

        // Wallet Module — Payment Methods, Deposits, Withdrawals & Ledger
        Route::get('payment-methods', [PaymentMethodAdminController::class, 'index'])->name('payment_methods.index');
        Route::post('payment-methods', [PaymentMethodAdminController::class, 'store'])->name('payment_methods.store');
        Route::put('payment-methods/{paymentMethod}', [PaymentMethodAdminController::class, 'update'])->name('payment_methods.update');
        Route::post('payment-methods/{paymentMethod}/toggle', [PaymentMethodAdminController::class, 'toggle'])->name('payment_methods.toggle');
        Route::delete('payment-methods/{paymentMethod}', [PaymentMethodAdminController::class, 'destroy'])->name('payment_methods.destroy');

        Route::get('wallet', [WalletAdminController::class, 'index'])->name('wallet.index');
        Route::post('wallet/adjust', [WalletAdminController::class, 'adjust'])->name('wallet.adjust');
        Route::post('wallet/deposits/{deposit}/approve', [WalletAdminController::class, 'approveDeposit'])->name('wallet.deposits.approve');
        Route::post('wallet/deposits/{deposit}/reject', [WalletAdminController::class, 'rejectDeposit'])->name('wallet.deposits.reject');
        Route::post('wallet/withdrawals/{withdrawal}/approve', [WalletAdminController::class, 'approveWithdrawal'])->name('wallet.withdrawals.approve');
        Route::post('wallet/withdrawals/{withdrawal}/reject', [WalletAdminController::class, 'rejectWithdrawal'])->name('wallet.withdrawals.reject');

        // Referral Module — Multi-Level Referral & Commission Management
        Route::prefix('referrals')->name('referrals.')->group(function () {
            Route::get('/', [ReferralAdminController::class, 'dashboard'])->name('dashboard');
            Route::get('/settings', [ReferralAdminController::class, 'settings'])->name('settings');
            Route::post('/settings', [ReferralAdminController::class, 'updateSettings'])->name('settings.update');
            Route::post('/levels', [ReferralAdminController::class, 'storeLevel'])->name('levels.store');
            Route::post('/levels/{level}/toggle', [ReferralAdminController::class, 'toggleLevel'])->name('levels.toggle');
            Route::delete('/levels/{level}', [ReferralAdminController::class, 'destroyLevel'])->name('levels.destroy');
            Route::post('/package-rules', [ReferralAdminController::class, 'storePackageRule'])->name('package_rules.store');
            Route::delete('/package-rules/{rule}', [ReferralAdminController::class, 'destroyPackageRule'])->name('package_rules.destroy');
            Route::get('/commissions', [ReferralAdminController::class, 'commissions'])->name('commissions');
            Route::get('/commissions/export', [ReferralAdminController::class, 'exportCommissionsCsv'])->name('commissions.export');
            Route::post('/commissions/{commission}/approve', [ReferralAdminController::class, 'approveCommission'])->name('commissions.approve');
            Route::post('/commissions/{commission}/reject', [ReferralAdminController::class, 'rejectCommission'])->name('commissions.reject');
            Route::post('/commissions/{commission}/reverse', [ReferralAdminController::class, 'reverseCommission'])->name('commissions.reverse');
            Route::get('/users', [ReferralAdminController::class, 'users'])->name('users');
            Route::post('/users/{user}/toggle-suspend', [ReferralAdminController::class, 'toggleUserReferralSuspension'])->name('users.toggle_suspend');
        });

        // KYC Verification Management
        Route::get('kyc', [KycAdminController::class, 'index'])->name('kyc.index');
        Route::get('kyc/{kyc}', [KycAdminController::class, 'show'])->name('kyc.show');
        Route::post('kyc/{kyc}/approve', [KycAdminController::class, 'approve'])->name('kyc.approve');
        Route::post('kyc/{kyc}/reject', [KycAdminController::class, 'reject'])->name('kyc.reject');

        // Homepage & App Image-Only Sliders
        Route::get('sliders', [SliderAdminController::class, 'index'])->name('sliders.index');
        Route::post('sliders', [SliderAdminController::class, 'store'])->name('sliders.store');
        Route::put('sliders/{slider}', [SliderAdminController::class, 'update'])->name('sliders.update');
        Route::post('sliders/{slider}/toggle', [SliderAdminController::class, 'toggle'])->name('sliders.toggle');
        Route::post('sliders/{slider}/reorder', [SliderAdminController::class, 'reorder'])->name('sliders.reorder');
        Route::delete('sliders/{slider}', [SliderAdminController::class, 'destroy'])->name('sliders.destroy');

        // Admin Profile & Password
        Route::get('profile', [AdminProfileController::class, 'index'])->name('profile.index');
        Route::post('profile', [AdminProfileController::class, 'update'])->name('profile.update');

        // Customer Support Channels (Telegram / WhatsApp), Bot Alerts & Live Chat
        Route::get('support', [SupportAdminController::class, 'index'])->name('support.index');
        Route::post('support/channels', [SupportAdminController::class, 'storeChannel'])->name('support.channels.store');
        Route::put('support/channels/{channel}', [SupportAdminController::class, 'updateChannel'])->name('support.channels.update');
        Route::post('support/channels/{channel}/toggle', [SupportAdminController::class, 'toggleChannel'])->name('support.channels.toggle');
        Route::delete('support/channels/{channel}', [SupportAdminController::class, 'destroyChannel'])->name('support.channels.destroy');
        Route::post('support/telegram', [SupportAdminController::class, 'updateTelegram'])->name('support.telegram.update');
        Route::post('support/telegram/test', [SupportAdminController::class, 'testTelegram'])->name('support.telegram.test');

        Route::get('live-chat', [SupportAdminController::class, 'liveChatIndex'])->name('livechat.index');
        Route::get('live-chat/{user}', [SupportAdminController::class, 'liveChatThread'])->name('livechat.thread');
        Route::post('live-chat/{user}', [SupportAdminController::class, 'replyLiveChat'])->name('livechat.reply');

        // Users Management (Block / Unblock & Balance +/- Adjustment)
        Route::get('users', [UserAdminController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserAdminController::class, 'show'])->name('users.show');
        Route::post('users/{user}/toggle-block', [UserAdminController::class, 'toggleBlock'])->name('users.toggle_block');
        Route::post('users/{user}/adjust-balance', [UserAdminController::class, 'adjustBalance'])->name('users.adjust_balance');

        // Community Posts Moderation & Social Posting ON/OFF Controls
        Route::get('social-posts', [\App\Http\Controllers\Admin\SocialPostAdminController::class, 'index'])->name('social_posts.index');
        Route::post('social-posts/settings', [\App\Http\Controllers\Admin\SocialPostAdminController::class, 'updateSettings'])->name('social_posts.settings');
        Route::put('social-posts/{post}', [\App\Http\Controllers\Admin\SocialPostAdminController::class, 'update'])->name('social_posts.update');
        Route::delete('social-posts/{post}', [\App\Http\Controllers\Admin\SocialPostAdminController::class, 'destroy'])->name('social_posts.destroy');

        // Dynamic Notice Board (Website & Flutter App)
        Route::get('notices', [NoticeAdminController::class, 'index'])->name('notices.index');
        Route::post('notices', [NoticeAdminController::class, 'store'])->name('notices.store');
        Route::put('notices/{notice}', [NoticeAdminController::class, 'update'])->name('notices.update');
        Route::post('notices/{notice}/toggle', [NoticeAdminController::class, 'toggle'])->name('notices.toggle');
        Route::delete('notices/{notice}', [NoticeAdminController::class, 'destroy'])->name('notices.destroy');

        // Audit & System Settings
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('settings', [SiteSettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SiteSettingController::class, 'update'])->name('settings.update');
    });
});
