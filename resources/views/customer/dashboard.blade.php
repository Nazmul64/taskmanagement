@extends('customer.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <!-- Header Greeting -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Freelancer Dashboard</h1>
            <p class="text-sm text-slate-500 mt-0.5 flex items-center gap-1.5 flex-wrap">
                <span>Welcome back, <strong class="text-slate-800">{{ $user->name }}</strong></span>
                @if($user->kyc_verified)
                    @include('partials.verified-badge')
                @endif
                <span>• Currency: <strong>{{ $user->preferred_currency }}</strong> ({{ $user->formatMoney((float) $user->wallet_balance) }})</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(!$user->kyc_verified)
                <a href="{{ route('customer.kyc.index') }}"
                   class="px-4 py-2 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 text-xs font-bold hover:bg-sky-100 transition">
                    {{ $user->kyc_status === 'pending' ? '⏳ KYC Pending' : '✓ Verify KYC (Blue Tick)' }}
                </a>
            @endif
            <a href="{{ route('customer.wallet.statement') }}"
               class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                View Statement
            </a>
            <a href="{{ route('customer.wallet.deposit_page') }}"
               class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shadow-sm transition">
                + Deposit
            </a>
            <a href="{{ route('customer.wallet.withdraw_page') }}"
               class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 shadow-sm transition">
                ↗ Withdraw
            </a>
            <a href="{{ route('customer.support.index') }}"
               class="px-4 py-2 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 text-xs font-bold hover:bg-sky-100 transition">
                💬 Support
            </a>
            <a href="{{ route('customer.tasks.index') }}"
               class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 shadow-sm transition">
                🔍 Browse All Jobs
            </a>
        </div>
    </div>

    <!-- Dynamic Notice Board -->
    @include('partials.notice-board')

    <!-- Subscription Status Banner -->
    @if($activeSub)
        <div class="bg-gradient-to-r from-indigo-600 to-violet-600 rounded-2xl p-6 text-white shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/20 border border-emerald-300/40 text-emerald-100 text-xs font-semibold">
                        Active Subscription
                    </span>
                    <span class="text-xs text-indigo-100 font-mono">{{ $activeSub->subscription_code }}</span>
                </div>
                <h2 class="text-xl font-bold mt-2">{{ $activeSub->plan->name }}</h2>
                <p class="text-sm text-indigo-100 mt-0.5">
                    Expires: {{ $activeSub->expiration_date?->format('d M Y, h:i A') ?? 'N/A' }}
                    • <strong>{{ $activeSub->remaining_days }} days remaining</strong>
                </p>
            </div>
            <div class="bg-white/15 backdrop-blur rounded-xl px-5 py-3.5 min-w-[220px]">
                <div class="flex items-center justify-between text-xs text-indigo-100 mb-1.5">
                    <span>Today's Task Slots</span>
                    <span class="font-bold text-white">{{ $slotSummary['used_today'] }} / {{ $slotSummary['daily_limit'] }}</span>
                </div>
                @php
                    $slotPct = $slotSummary['daily_limit'] > 0
                        ? min(100, round(($slotSummary['used_today'] / $slotSummary['daily_limit']) * 100))
                        : 0;
                @endphp
                <div class="w-full h-2 rounded-full bg-white/25 overflow-hidden">
                    <div class="h-full bg-emerald-300 rounded-full" style="width: {{ $slotPct }}%"></div>
                </div>
                <div class="text-xs text-indigo-100 mt-1.5">
                    <strong>{{ $slotSummary['remaining_today'] }}</strong> slots left today
                </div>
            </div>
        </div>
    @elseif($pendingSubscription)
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">
                    Payment Pending Verification
                </span>
                <h2 class="text-lg font-bold text-amber-950 mt-1">
                    {{ $pendingSubscription->plan?->name ?? 'Subscription Package' }} ({{ $pendingSubscription->subscription_code }})
                </h2>
                <p class="text-sm text-amber-800 mt-0.5">
                    Your payment is under Admin review. Once verified, your daily task slots will unlock automatically.
                </p>
            </div>
            <a href="{{ route('customer.subscriptions.history') }}"
               class="px-4 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 shrink-0 transition">
                View Status
            </a>
        </div>
    @else
        <div class="bg-gradient-to-r from-indigo-600 to-sky-600 rounded-2xl p-6 text-white shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/20 text-white text-xs font-semibold">
                    Free Trial Active ({{ $slotSummary['free_trial_remaining'] }} / {{ $slotSummary['free_trial_limit'] }} Free Tasks Left)
                </span>
                <h2 class="text-xl font-bold mt-2">Try {{ $slotSummary['free_trial_limit'] }} Free Tasks & Earn to Your Wallet!</h2>
                <p class="text-sm text-indigo-100 mt-1">
                    @if($slotSummary['free_trial_remaining'] > 0)
                        You can complete <strong>{{ $slotSummary['free_trial_remaining'] }} more free task(s)</strong> right now. Rewards will be added to your wallet, and you can withdraw them after purchasing any subscription package.
                    @else
                        You have completed all {{ $slotSummary['free_trial_limit'] }} free trial tasks! Purchase a subscription package to continue earning and unlock withdrawals.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                @if($slotSummary['free_trial_remaining'] > 0)
                    <a href="{{ route('customer.tasks.index') }}"
                       class="px-4 py-2.5 rounded-xl bg-white text-indigo-700 text-sm font-bold hover:bg-indigo-50 shadow-sm transition">
                        Do Free Tasks →
                    </a>
                @endif
                <a href="{{ route('customer.subscriptions.index') }}"
                   class="px-4 py-2.5 rounded-xl bg-indigo-900/40 border border-white/30 text-white text-sm font-semibold hover:bg-indigo-900/60 transition">
                    Buy Package (Unlock Withdraw)
                </a>
            </div>
        </div>
    @endif

    <!-- Active Package Links (Facebook / YouTube / Website) -->
    @if($activeSub && ($activeSub->plan->facebook_url || $activeSub->plan->youtube_url || $activeSub->plan->website_url))
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-slate-900 text-sm">{{ $activeSub->plan->name }} — Package Task Links</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if((float) $activeSub->plan->profit_percentage > 0)
                        Target Return: <strong>৳{{ number_format($activeSub->plan->total_return_amount, 2) }}</strong> (+{{ rtrim(rtrim(number_format((float) $activeSub->plan->profit_percentage, 2), '0'), '.') }}% Profit)
                    @else
                        Quick access to links configured for your package.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($activeSub->plan->facebook_url)
                    <a href="{{ $activeSub->plan->facebook_url }}" target="_blank" rel="noopener"
                       class="px-3.5 py-2 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold hover:bg-blue-100 transition">
                        Facebook Page ↗
                    </a>
                @endif
                @if($activeSub->plan->youtube_url)
                    <a href="{{ $activeSub->plan->youtube_url }}" target="_blank" rel="noopener"
                       class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold hover:bg-rose-100 transition">
                        YouTube Channel ↗
                    </a>
                @endif
                @if($activeSub->plan->website_url)
                    <a href="{{ $activeSub->plan->website_url }}" target="_blank" rel="noopener"
                       class="px-3.5 py-2 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold hover:bg-amber-100 transition">
                        Partner Website ({{ $activeSub->plan->website_visit_timer_seconds }}s) ↗
                    </a>
                @endif
            </div>
        </div>
    @endif

    @if($resubmitCount > 0)
        <div class="bg-orange-50 border border-orange-200 rounded-xl px-4 py-3 flex items-center justify-between gap-3 text-sm text-orange-900">
            <span>You have <strong>{{ $resubmitCount }}</strong> submission(s) that require new screenshot/evidence resubmission.</span>
            <a href="{{ route('customer.submissions.index', ['status' => 'resubmission_required']) }}"
               class="font-semibold text-orange-700 underline shrink-0">Fix Now →</a>
        </div>
    @endif

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Available Wallet Balance ({{ $user->preferred_currency }})</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $user->formatMoney((float) $user->wallet_balance) }}</div>
            <div class="text-xs text-slate-400 mt-1">Today approved: {{ $user->formatMoney($todayApprovedEarnings) }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Pending Earnings (In Review)</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $user->formatMoney($pendingEarnings) }}</div>
            <div class="text-xs text-slate-400 mt-1">{{ $pendingReviews }} submission(s) awaiting review</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Approved Tasks</div>
            <div class="text-2xl font-extrabold text-indigo-600 mt-1">{{ $approvedTasks }}</div>
            <div class="text-xs text-slate-400 mt-1">{{ $completedTasks }} total active/approved submissions</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Remaining Slots Today</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $slotSummary['remaining_today'] }}</div>
            <div class="text-xs text-slate-400 mt-1">Daily limit: {{ $slotSummary['daily_limit'] }} tasks</div>
        </div>
    </div>

    <!-- MicroJob 3-Column Overview: My Submissions | Available Jobs | Top Referrers -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- My Submissions Summary -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between space-y-4">
            <h3 class="font-bold text-slate-900 text-sm">My Submissions</h3>
            <div class="space-y-2.5 text-sm">
                <div class="flex items-center justify-between">
                    <span class="text-slate-600">🕒 Pending Review</span>
                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-xs font-bold">{{ $pendingReviews }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-600">✅ Approved</span>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-xs font-bold">{{ $approvedTasks }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-600">❌ Rejected</span>
                    <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 text-xs font-bold">{{ $rejectedTasks }}</span>
                </div>
            </div>
            <a href="{{ route('customer.submissions.index') }}"
               class="inline-block text-center px-4 py-2 rounded-xl border border-emerald-200 text-emerald-700 text-xs font-bold hover:bg-emerald-50 transition">
                View All Submissions
            </a>
        </div>

        <!-- Available Jobs CTA Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col items-center justify-center text-center space-y-3">
            <div class="w-full flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Available Jobs</h3>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">{{ $availableJobsCount }} Active</span>
            </div>
            <div class="text-3xl">💼</div>
            <div class="text-3xl font-extrabold text-slate-900">{{ $availableJobsCount }}</div>
            <div class="text-xs text-slate-500">jobs available for you</div>
            <a href="{{ route('customer.tasks.index') }}"
               class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                🔍 Browse All Jobs
            </a>
        </div>

        <!-- Top Referrers Mini-Leaderboard -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Top Referrers</h3>
                <a href="{{ route('customer.leaderboard.index', ['tab' => 'referrers']) }}" class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Top 10 →</a>
            </div>
            <div class="divide-y divide-slate-100 text-xs flex-1">
                @forelse($topReferrers as $idx => $ref)
                    @php $r = $idx + 1; $u = $ref->parent; @endphp
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-5 font-bold text-slate-600">{{ $r === 1 ? '🥇' : ($r === 2 ? '🥈' : ($r === 3 ? '🥉' : $r)) }}</span>
                            <span class="font-semibold text-slate-800 truncate">{{ $u?->name ?? 'Member' }}</span>
                        </div>
                        <span class="font-extrabold text-emerald-600 shrink-0">{{ $ref->referrals_count }}</span>
                    </div>
                @empty
                    <div class="py-6 text-center text-slate-400">No referrals ranked yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Submissions & Notifications -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900">Recent Task Submissions</h3>
                <a href="{{ route('customer.submissions.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                    View All →
                </a>
            </div>
            @if($recentSubmissions->isEmpty())
                <div class="p-8 text-center text-sm text-slate-500">
                    You haven't submitted any tasks yet.
                    <a href="{{ route('customer.tasks.index') }}" class="text-indigo-600 font-semibold hover:underline">Browse Tasks</a>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($recentSubmissions as $sub)
                        @php
                            $badge = match($sub->status) {
                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'under_review' => 'bg-sky-50 text-sky-700 border-sky-200',
                                'resubmission_required' => 'bg-orange-50 text-orange-700 border-orange-200',
                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                            <div class="min-w-0">
                                <div class="font-semibold text-sm text-slate-900 truncate">{{ $sub->task?->title ?? 'Task' }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    <span class="font-mono">{{ $sub->submission_code }}</span>
                                    • {{ $sub->submitted_at?->diffForHumans() }}
                                    • {{ $sub->evidences->count() }} proof file(s)
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-sm font-bold text-slate-900">
                                    ৳{{ number_format((float) ($sub->approved_reward ?? $sub->requested_reward), 2) }}
                                </div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $badge }}">
                                    {{ str_replace('_', ' ', ucfirst($sub->status)) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900">Notifications</h3>
                <a href="{{ route('customer.notifications.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                    All →
                </a>
            </div>
            @if($recentNotifications->isEmpty())
                <div class="p-8 text-center text-sm text-slate-500">No notifications yet.</div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($recentNotifications as $notif)
                        <div class="px-5 py-3.5 {{ $notif->is_read ? '' : 'bg-indigo-50/40' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold text-xs text-slate-900">{{ $notif->title }}</div>
                                @if(!$notif->is_read)
                                    <span class="w-2 h-2 rounded-full bg-indigo-600 mt-1 shrink-0"></span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-600 mt-1 line-clamp-2">{{ $notif->message }}</p>
                            <div class="text-[11px] text-slate-400 mt-1">{{ $notif->created_at?->diffForHumans() }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
