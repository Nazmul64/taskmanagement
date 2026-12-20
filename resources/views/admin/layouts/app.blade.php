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
<body class="bg-slate-100 text-slate-800 min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-200 flex flex-col shrink-0 min-h-screen">
        <div class="p-5 border-b border-slate-800 flex items-center gap-3">
            @if(!empty($siteSettings?->website_logo_url))
                <img src="{{ $siteSettings->website_logo_url }}" alt="Logo" class="w-9 h-9 rounded-lg object-contain bg-white p-0.5 shrink-0">
            @endif
            <div class="min-w-0">
                <h1 class="text-lg font-bold text-white tracking-tight truncate">{{ $siteSettings->website_name ?? 'Task Platform' }}</h1>
                <p class="text-xs text-slate-400 mt-0.5">Admin Control Center</p>
            </div>
        </div>

        <nav class="flex-1 p-3 space-y-1 text-sm">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Dashboard</span>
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
            <a href="{{ route('admin.tasks.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.tasks.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Tasks & Rewards</span>
            </a>
            <a href="{{ route('admin.submissions.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.submissions.*') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <span>Task Submissions Review</span>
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
                $adminUnreadChats = \Illuminate\Support\Facades\Schema::hasTable('support_messages')
                    ? \App\Models\SupportMessage::where('sender_role', 'user')->where('is_read_by_admin', false)->count()
                    : 0;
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
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between">
            <h2 class="text-xl font-semibold text-slate-800">@yield('header', 'Dashboard')</h2>
            <span class="text-xs px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-medium">
                Single Source of Truth • Laravel 12
            </span>
        </header>

        <main class="p-6 flex-1 space-y-6">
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
</body>
</html>
