<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Subscription\Services\SubscriptionPlanService;
use App\Modules\Referral\Models\ReferralCommissionLevel;
use App\Modules\Referral\Models\ReferralSetting;
use App\Modules\Referral\Services\ReferralService;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Wallet\Models\PaymentMethod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin (Email & Password both admin@gmail.com as requested)
        $admin = User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Super Admin',
                'phone' => '01700000000',
                'password' => Hash::make('admin@gmail.com'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        // 2. Demo Regular User
        $demoUser = User::updateOrCreate(
            ['email' => 'user@gmail.com'],
            [
                'name' => 'Demo User',
                'phone' => '01711111111',
                'password' => Hash::make('user1234'),
                'role' => 'user',
                'is_active' => true,
            ]
        );

        // 3. Dynamic Subscription Packages
        $planService = app(SubscriptionPlanService::class);
        $plansSeed = [
            ['name' => 'Starter', 'price_bdt' => 500, 'profit_percentage' => 30, 'duration_value' => 15, 'duration_unit' => 'days', 'daily_task_limit' => 2, 'min_withdrawal_eligibility' => 200, 'display_order' => 1],
            ['name' => 'Basic', 'price_bdt' => 1200, 'profit_percentage' => 35, 'duration_value' => 30, 'duration_unit' => 'days', 'daily_task_limit' => 3, 'min_withdrawal_eligibility' => 300, 'display_order' => 2],
            ['name' => 'Standard', 'price_bdt' => 2000, 'profit_percentage' => 40, 'duration_value' => 30, 'duration_unit' => 'days', 'daily_task_limit' => 4, 'min_withdrawal_eligibility' => 500, 'display_order' => 3],
            ['name' => 'Silver', 'price_bdt' => 2500, 'profit_percentage' => 40, 'duration_value' => 15, 'duration_unit' => 'days', 'daily_task_limit' => 5, 'min_withdrawal_eligibility' => 500, 'display_order' => 4],
            ['name' => 'Gold', 'price_bdt' => 3800, 'profit_percentage' => 50, 'duration_value' => 15, 'duration_unit' => 'days', 'daily_task_limit' => 7, 'min_withdrawal_eligibility' => 500, 'display_order' => 5],
            ['name' => 'Premium', 'price_bdt' => 5000, 'profit_percentage' => 60, 'duration_value' => 15, 'duration_unit' => 'days', 'daily_task_limit' => 10, 'min_withdrawal_eligibility' => 500, 'display_order' => 6],
            ['name' => 'Professional', 'price_bdt' => 9000, 'profit_percentage' => 70, 'duration_value' => 30, 'duration_unit' => 'days', 'daily_task_limit' => 15, 'min_withdrawal_eligibility' => 500, 'display_order' => 7],
        ];

        $starterPlan = null;
        foreach ($plansSeed as $p) {
            $imagePath = 'uploads/subscription/'.strtolower($p['name']).'.png';
            $existing = SubscriptionPlan::where('name', $p['name'])->first();
            if (! $existing) {
                $created = $planService->create(array_merge($p, [
                    'image' => $imagePath,
                    'has_website_visit' => true,
                    'website_visit_timer_seconds' => 20,
                    'description' => "{$p['name']} dynamic package with {$p['daily_task_limit']} daily task slots and {$p['profit_percentage']}% profit.",
                    'status' => 'active',
                ]), [
                    "{$p['daily_task_limit']} Daily Task Slots",
                    "{$p['profit_percentage']}% Extra Profit Included",
                    'Instant Wallet Ledger Tracking',
                    'Admin-Verified Fair Rewards',
                ]);
                if ($p['name'] === 'Starter') {
                    $starterPlan = $created;
                }
            } else {
                $updates = [];
                if (! $existing->image || str_starts_with($existing->image, 'plans/')) {
                    $updates['image'] = $imagePath;
                }
                if ((float) $existing->profit_percentage <= 0) {
                    $updates['profit_percentage'] = $p['profit_percentage'];
                }
                if (! empty($updates)) {
                    $existing->update($updates);
                }
                if ($p['name'] === 'Starter') {
                    $starterPlan = $existing;
                }
            }
        }

        // Grant Starter package to demo user if they don't have an active subscription
        if ($starterPlan && ! $demoUser->activeSubscription()->exists()) {
            app(SubscriptionEngineService::class)->grantSubscriptionToUser(
                $demoUser,
                $starterPlan,
                $admin,
                'Initial demo access granted by seeder'
            );
        }

        // 4. Task Categories (All 27 Dynamic MicroJob Categories + Subcategories from screenshots)
        $categoriesData = [
            ['name' => 'Ads Click, SEO, Visit, Search, Engage', 'slug' => 'website-testing', 'display_order' => 1, 'subcategories' => ['1-3 Page Visit & Ads Click', '1-5 Page Visit & Ads Click', '1-7 Page Visit & Ads Click', 'Website Search & 1-3 Article Visit', 'Website Search & 1-5 Article Visit', 'Website Search & 1-7 Article Visit', 'Website Search & 1-10+ Article Visit', 'Website Search, 1-10 Article Visit & Article Share', 'Website Search, 1-10 Article Visit & Comment']],
            ['name' => 'Airdrop/Offer Join', 'slug' => 'airdrop-offer-join', 'display_order' => 2, 'subcategories' => ['Telegram Airdrop Join', 'Crypto Offer Sign Up', 'Waitlist Registration', 'Referral Offer Join']],
            ['name' => 'Answers', 'slug' => 'answers', 'display_order' => 3, 'subcategories' => ['Q&A Post Answer', 'Poll / Vote Answer', 'Community Forum Answer']],
            ['name' => 'Comment on other blogs', 'slug' => 'comment-on-other-blogs', 'display_order' => 4, 'subcategories' => ['Blog Article Comment', 'WordPress Comment + Backlink', 'News Article Comment']],
            ['name' => 'Computer Programs', 'slug' => 'computer-programs', 'display_order' => 5, 'subcategories' => ['Software Download & Install', 'Browser Extension Install & Review']],
            ['name' => 'Data Entry', 'slug' => 'data-entry', 'display_order' => 6, 'subcategories' => ['Copy Paste Data Entry', 'Web Research & Spreadsheet', 'Product Listing Entry', 'Form Filling']],
            ['name' => 'Discord', 'slug' => 'discord', 'display_order' => 7, 'subcategories' => ['Join Discord Server', 'Join + Verify Server', 'Join + Send Message']],
            ['name' => 'Facebook', 'slug' => 'social-media-engagement', 'display_order' => 8, 'subcategories' => ['Facebook Page Follow & Like', 'Facebook Post Like & Reaction', 'Facebook Post Comment', 'Facebook Post Share', 'Facebook Group Join', 'Facebook Video Watch (3m) + Like', 'Facebook Video Watch (5m) + Comment', 'Facebook Page Invite Friends']],
            ['name' => 'Forums', 'slug' => 'forums', 'display_order' => 9, 'subcategories' => ['Forum Registration', 'Forum Thread Post', 'Forum Reply / Comment']],
            ['name' => 'Gmail Account', 'slug' => 'gmail-account', 'display_order' => 10, 'subcategories' => ['Email Newsletter Subscribe', 'Email Verification Sign Up']],
            ['name' => 'Identity Verification', 'slug' => 'identity-verification', 'display_order' => 11, 'subcategories' => ['App Account Verification', 'Profile Completion']],
            ['name' => 'Instagram', 'slug' => 'instagram', 'display_order' => 12, 'subcategories' => ['Instagram Follow', 'Instagram Post Like', 'Instagram Post Comment', 'Instagram Reel Watch + Like', 'Instagram Story Share']],
            ['name' => 'Linkedin', 'slug' => 'linkedin', 'display_order' => 13, 'subcategories' => ['LinkedIn Follow Company', 'LinkedIn Post Like & Comment', 'LinkedIn Connection Request']],
            ['name' => 'Medium', 'slug' => 'medium', 'display_order' => 14, 'subcategories' => ['Medium Follow Author', 'Medium Article Clap & Comment']],
            ['name' => 'Mobile Application', 'slug' => 'application-testing', 'display_order' => 15, 'subcategories' => ['Android App Install & Open', 'App Install + 5 Star Review', 'App Sign Up & Screenshot']],
            ['name' => 'Other', 'slug' => 'other', 'display_order' => 16, 'subcategories' => ['Custom Micro-Job Task']],
            ['name' => 'Promotion', 'slug' => 'promotion', 'display_order' => 17, 'subcategories' => ['Social Media Post Promotion', 'WhatsApp Status Share', 'Facebook Story Share']],
            ['name' => 'Quora', 'slug' => 'quora', 'display_order' => 18, 'subcategories' => ['Quora Upvote Answer', 'Quora Follow Space', 'Quora Question & Answer']],
            ['name' => 'Reddit', 'slug' => 'reddit', 'display_order' => 19, 'subcategories' => ['Reddit Upvote Post', 'Reddit Comment', 'Reddit Join Subreddit']],
            ['name' => 'Review', 'slug' => 'review', 'display_order' => 20, 'subcategories' => ['Google Maps Review', 'Trustpilot Review', 'Facebook Page Review', 'App Store Review']],
            ['name' => 'Sign Up', 'slug' => 'sign-up', 'display_order' => 21, 'subcategories' => ['Website Simple Sign Up', 'Sign Up + Email Verify', 'Sign Up + Complete Profile']],
            ['name' => 'Snapchat', 'slug' => 'snapchat', 'display_order' => 22, 'subcategories' => ['Snapchat Add / Subscribe']],
            ['name' => 'Survey', 'slug' => 'online-survey', 'display_order' => 23, 'subcategories' => ['Short Online Survey (2-5m)', 'Google Form Survey', 'Product Feedback Survey']],
            ['name' => 'Telegram', 'slug' => 'telegram', 'display_order' => 24, 'subcategories' => ['Telegram Channel Join', 'Telegram Group Join', 'Telegram Bot Start', 'Telegram Post Reaction']],
            ['name' => 'Tiktok', 'slug' => 'tiktok', 'display_order' => 25, 'subcategories' => ['Create a video', 'Like / Follow', 'Share a Video', 'Watch + Like + Comment + Share', 'Watch a Video (up to 1m)', 'Watch a Video (up to 3m)', 'Watch a Video (up to 5m)', 'Watch a Video (up to 8m)']],
            ['name' => 'Toffee', 'slug' => 'toffee', 'display_order' => 26, 'subcategories' => ['Toffee Channel Follow', 'Toffee Video Watch (3m)', 'Toffee Video Watch (5m)', 'Toffee Video Like & Comment']],
            ['name' => 'Twitter', 'slug' => 'twitter', 'display_order' => 27, 'subcategories' => ['Twitter / X Follow', 'Twitter Like & Retweet', 'Twitter Comment / Reply']],
            ['name' => 'Whats-App', 'slug' => 'whats-app', 'display_order' => 28, 'subcategories' => ['WhatsApp Channel Follow', 'WhatsApp Group Join']],
            ['name' => 'Youtube', 'slug' => 'youtube-engagement', 'display_order' => 29, 'subcategories' => ['YouTube Channel Subscribe & Bell', 'YouTube Video Watch (up to 1m)', 'YouTube Video Watch (up to 3m) + Like', 'YouTube Video Watch (up to 5m) + Comment', 'YouTube Video Watch (up to 8m)', 'YouTube Shorts Watch + Like', 'YouTube Video Share']],
        ];

        $catMap = [];
        foreach ($categoriesData as $cat) {
            $catMap[$cat['slug']] = TaskCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true])
            );
        }

        // 5. Sample Dynamic Tasks (Website Timer + YouTube/Facebook Screenshot tasks)
        if (Task::count() === 0) {
            Task::create([
                'task_category_id' => $catMap['website-testing']->id,
                'title' => 'Visit Partner Website & Stay 15 Seconds',
                'description' => 'Open the target website link, browse the homepage for at least 15 seconds, and claim automatic reward.',
                'instructions' => "1. Tap 'Start Visit & Timer' button.\n2. Open the reference URL in browser.\n3. Stay for at least 15 seconds.\n4. Return and tap 'Complete & Claim Reward'.",
                'reference_url' => 'https://example.com',
                'reward_amount' => 15.00,
                'required_evidence_type' => 'timer_visit',
                'required_stay_seconds' => 15,
                'allow_multiple_evidence' => false,
                'max_evidence_size_kb' => 5120,
                'estimated_completion_minutes' => 1,
                'verification_method' => 'auto_timer',
                'status' => 'active',
                'created_by' => $admin->id,
            ]);

            Task::create([
                'task_category_id' => $catMap['social-media-engagement']->id,
                'title' => 'YouTube Channel Subscribe & Screenshot Proof',
                'description' => 'Subscribe to our official YouTube channel and upload a clear screenshot showing the Subscribed button.',
                'instructions' => "1. Click the YouTube channel link.\n2. Subscribe and tap the bell icon.\n3. Take a full screenshot clearly showing 'Subscribed'.\n4. Upload the screenshot here for Admin approval.",
                'reference_url' => 'https://www.youtube.com',
                'reward_amount' => 25.00,
                'required_evidence_type' => 'screenshot',
                'required_stay_seconds' => 0,
                'allow_multiple_evidence' => true,
                'max_evidence_size_kb' => 5120,
                'estimated_completion_minutes' => 3,
                'verification_method' => 'manual',
                'status' => 'active',
                'created_by' => $admin->id,
            ]);

            Task::create([
                'task_category_id' => $catMap['social-media-engagement']->id,
                'title' => 'Facebook Page Follow, Comment & Screenshot',
                'description' => 'Follow the Facebook page, leave a genuine comment on the pinned post, and submit screenshots.',
                'instructions' => "1. Click 'Open & Start Task' to open the Facebook page.\n2. Tap Follow/Like.\n3. Post a relevant comment on the latest post.\n4. Upload screenshot(s) showing Follow + Comment for Admin approval.",
                'reference_url' => 'https://www.facebook.com',
                'reward_amount' => 30.00,
                'required_evidence_type' => 'screenshot',
                'required_stay_seconds' => 0,
                'allow_multiple_evidence' => true,
                'max_evidence_size_kb' => 5120,
                'estimated_completion_minutes' => 4,
                'verification_method' => 'manual',
                'status' => 'active',
                'created_by' => $admin->id,
            ]);

            Task::create([
                'task_category_id' => $catMap['social-media-engagement']->id,
                'title' => 'Watch YouTube Video (3 Minutes) & Upload Screenshot',
                'description' => 'Watch our YouTube video for at least 3 minutes (180 seconds), like the video, and upload a screenshot showing the watched progress bar.',
                'instructions' => "1. Click 'Open & Start Watch Timer'.\n2. Watch the YouTube video for the full 3 minutes (180 seconds).\n3. Take a screenshot showing the video player progress bar near 3:00.\n4. Upload the screenshot here for Admin review and wallet credit.",
                'reference_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'reward_amount' => 40.00,
                'required_evidence_type' => 'screenshot',
                'required_stay_seconds' => 180,
                'allow_multiple_evidence' => false,
                'max_evidence_size_kb' => 5120,
                'estimated_completion_minutes' => 4,
                'verification_method' => 'manual',
                'status' => 'active',
                'created_by' => $admin->id,
            ]);
        }

        // 6. Default Dynamic Payment Methods (Admin can add/edit/disable & set withdrawal commission %)
        $defaultMethods = [
            [
                'name' => 'bKash Personal',
                'code' => 'bkash',
                'account_number' => '01700000001',
                'account_type' => 'Personal (Send Money)',
                'instructions' => 'Send Money to this bKash number, then enter your TrxID and upload screenshot.',
                'withdrawal_commission_percent' => 5.00,
                'display_order' => 1,
            ],
            [
                'name' => 'Nagad Personal',
                'code' => 'nagad',
                'account_number' => '01700000002',
                'account_type' => 'Personal (Send Money)',
                'instructions' => 'Send Money to this Nagad number, then enter your TrxID and upload screenshot.',
                'withdrawal_commission_percent' => 5.00,
                'display_order' => 2,
            ],
            [
                'name' => 'Rocket Personal',
                'code' => 'rocket',
                'account_number' => '01700000003',
                'account_type' => 'Personal',
                'instructions' => 'Send Money to this Rocket number, then enter your TrxID and upload screenshot.',
                'withdrawal_commission_percent' => 5.00,
                'display_order' => 3,
            ],
            [
                'name' => 'Bank Transfer',
                'code' => 'bank',
                'account_number' => 'A/C: 1234567890 (City Bank)',
                'account_type' => 'Bank Account',
                'instructions' => 'Transfer to this bank account and upload your transfer receipt & reference ID.',
                'withdrawal_commission_percent' => 3.00,
                'display_order' => 4,
            ],
            [
                'name' => 'Manual Payment',
                'code' => 'manual',
                'account_number' => 'Contact Admin Support',
                'account_type' => 'Manual',
                'instructions' => 'Submit your manual payment reference and receipt screenshot for Admin approval.',
                'withdrawal_commission_percent' => 5.00,
                'display_order' => 5,
            ],
        ];

        foreach ($defaultMethods as $pm) {
            PaymentMethod::firstOrCreate(
                ['code' => $pm['code']],
                array_merge($pm, [
                    'supports_deposit' => true,
                    'supports_withdrawal' => true,
                    'is_active' => true,
                ])
            );
        }

        // 7. Default Multi-Level Referral Settings & 3 Commission Levels (10% / 5% / 2%)
        ReferralSetting::current();
        $defaultLevels = [
            ['level_number' => 1, 'level_name' => 'Level 1 — Direct Referral', 'commission_type' => 'percentage', 'commission_value' => 10.00],
            ['level_number' => 2, 'level_name' => 'Level 2 — Second Tier', 'commission_type' => 'percentage', 'commission_value' => 5.00],
            ['level_number' => 3, 'level_name' => 'Level 3 — Third Tier', 'commission_type' => 'percentage', 'commission_value' => 2.00],
        ];
        foreach ($defaultLevels as $lvl) {
            ReferralCommissionLevel::firstOrCreate(
                ['level_number' => $lvl['level_number']],
                array_merge($lvl, [
                    'calculation_basis' => 'net_amount',
                    'min_purchase_amount' => 0,
                    'is_active' => true,
                ])
            );
        }

        // Ensure all existing users have a unique permanent referral code
        $referralService = app(ReferralService::class);
        User::whereNull('referral_code')->get()->each(fn (User $u) => $referralService->ensureUserReferralCode($u));
    }
}
