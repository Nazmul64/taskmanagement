<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') — {{ $siteSettings->website_name ?? 'Task Platform' }}</title>
    @if(!empty($siteSettings?->website_favicon_url))
        <link rel="icon" href="{{ $siteSettings->website_favicon_url }}">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex overflow-x-hidden">
    <!-- Mobile Sidebar Backdrop -->
    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar(false)" class="hidden fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"></div>

    <!-- Sidebar (Slide-over Drawer on Mobile, Fixed on Desktop) -->
    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] -translate-x-full transition-transform duration-200 ease-out lg:static lg:translate-x-0 lg:w-64 bg-slate-900 text-slate-200 flex flex-col shrink-0 min-h-screen overflow-y-auto">
        <div class="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                @if(!empty($siteSettings?->website_logo_url))
                    <img src="{{ $siteSettings->website_logo_url }}" alt="Logo" class="w-9 h-9 rounded-lg object-contain bg-white p-0.5 shrink-0">
                @endif
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-bold text-white tracking-tight truncate">{{ $siteSettings->website_name ?? 'Task Platform' }}</h1>
                    <p class="text-xs text-slate-400 mt-0.5">Admin Control Center</p>
                </div>
            </div>
            <button type="button" onclick="toggleAdminSidebar(false)" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800" aria-label="Close Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <nav class="flex-1 p-3 space-y-1 text-sm">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Total Users</span>
            </a>
            <a href="{{ route('admin.notices.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.notices.*') ? 'bg-amber-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Notice Board</span>
            </a>
            <a href="{{ route('admin.social_posts.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.social_posts.*') ? 'bg-blue-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Community Posts</span>
            </a>

            <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Subscription Module</p>
            <a href="{{ route('admin.plans.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.plans.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Subscription Packages</span>
            </a>
            <a href="{{ route('admin.subscriptions.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.subscriptions.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>User Subscriptions</span>
            </a>

            <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Task Module</p>
            <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.categories.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Task Categories</span>
            </a>
            <a href="{{ route('admin.subcategories.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.subcategories.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Task Subcategories</span>
            </a>
            <a href="{{ route('admin.tasks.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.tasks.*') && request()->query('filter') !== 'client' ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Tasks & Rewards</span>
            </a>
            @php
                $pendingClientJobsCount = \Illuminate\Support\Facades\Cache::remember('admin_pending_client_jobs_cnt', 30, fn () =>
                    \App\Modules\Task\Models\Task::whereNotNull('client_user_id')->where('approval_status', 'pending_admin')->count()
                );
            @endphp
            <a href="{{ route('admin.tasks.index', ['filter' => 'client']) }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('admin.tasks.index') && request()->query('filter') === 'client' ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Client Posts</span>
                @if($pendingClientJobsCount > 0)
                    <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-bold">{{ $pendingClientJobsCount }}</span>
                @endif
            </a>
            @php
                $pendingSubmissionsCount = \Illuminate\Support\Facades\Cache::remember('admin_pending_submissions_cnt', 15, fn () =>
                    \App\Modules\Task\Models\TaskSubmission::whereIn('status', ['pending', 'under_review'])->count()
                );
            @endphp
            <a href="{{ route('admin.submissions.index') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('admin.submissions.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Task Submissions Review</span>
                @if($pendingSubmissionsCount > 0)
                    <span class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold animate-pulse">{{ $pendingSubmissionsCount }}</span>
                @endif
            </a>

            <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Referral Module</p>
            <a href="{{ route('admin.referrals.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.referrals.dashboard') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Referral Dashboard</span>
            </a>
            <a href="{{ route('admin.referrals.settings') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.referrals.settings') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Commission Levels & Settings</span>
            </a>
            <a href="{{ route('admin.referrals.commissions') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.referrals.commissions*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Referral Commissions</span>
            </a>
            <a href="{{ route('admin.referrals.users') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.referrals.users*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Referral Users & Fraud</span>
            </a>

            <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Wallet & Audit</p>
            <a href="{{ route('admin.payment_methods.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.payment_methods.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Payment Methods</span>
            </a>
            <a href="{{ route('admin.wallet.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.wallet.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Wallet, Deposits & Withdrawals</span>
            </a>
            <a href="{{ route('admin.kyc.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.kyc.*') ? 'bg-sky-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>KYC & Blue Tick</span>
            </a>
            <a href="{{ route('admin.audit.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.audit.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Admin Audit Logs</span>
            </a>
            <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.settings.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>App & Website Settings</span>
            </a>
            <a href="{{ route('admin.sliders.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.sliders.*') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Homepage Sliders</span>
            </a>
            <a href="{{ route('admin.support.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.support.*') ? 'bg-sky-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Support & Telegram Bot</span>
            </a>
            @php
                $adminUnreadChats = \Illuminate\Support\Facades\Cache::remember('admin_unread_chats_cnt', 20, fn () =>
                    \App\Models\SupportMessage::where('sender_role', 'user')->where('is_read_by_admin', false)->count()
                );
            @endphp
            <a href="{{ route('admin.livechat.index') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg {{ request()->routeIs('admin.livechat.*') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Live Support Chat</span>
                @if($adminUnreadChats > 0)
                    <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold">{{ $adminUnreadChats }}</span>
                @endif
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs space-y-2">
            <a href="{{ route('admin.profile.index') }}" class="flex items-center gap-2.5 text-slate-200 hover:text-white transition">
                @if(auth()->user()?->avatar_url)
                    <img src="{{ auth()->user()->avatar_url }}" class="w-8 h-8 rounded-full object-cover border border-slate-600 shrink-0">
                @else
                    <div class="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <div class="font-semibold truncate">{{ auth()->user()?->name ?? 'Admin' }}</div>
                    <div class="text-[11px] text-slate-400 truncate">Edit Profile & Password</div>
                </div>
            </a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="w-full text-left text-rose-400 hover:text-rose-300 font-medium">Sign Out</button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0 w-full">
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200 px-3 sm:px-6 py-3 sm:py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" onclick="toggleAdminSidebar(true)" class="lg:hidden p-2 -ml-1 rounded-lg text-slate-700 hover:bg-slate-100 shrink-0" aria-label="Open Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h2 class="text-base sm:text-xl font-semibold text-slate-800 truncate">@yield('header', 'Dashboard')</h2>
            </div>
            <span class="hidden sm:inline-flex text-xs px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-medium shrink-0">
                Single Source of Truth • Laravel 12
            </span>
        </header>

        <main class="p-3 sm:p-5 lg:p-6 flex-1 space-y-5 min-w-0">
            @if (session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
    @include('partials.toast-alert')
    <script>
        function toggleAdminSidebar(open) {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
            }
        }
    </script>
</body>
</html>
