<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — {{ $siteSettings->website_name ?? 'Task Platform' }}@else{{ $siteSettings->website_title ?? 'Task Platform' }}@endif</title>
    @if(!empty($siteSettings?->website_favicon_url))
        <link rel="icon" href="{{ $siteSettings->website_favicon_url }}">
    @endif
    <link rel="preconnect" href="https://cdn.tailwindcss.com">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        html { scroll-behavior: smooth; }
        body { background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%); }
        .btn-gold {
            background: linear-gradient(180deg, #f7e199 0%, #dfb44b 55%, #b98924 100%);
            color: #2b1b04;
            border: 1px solid #fce8a4;
            box-shadow: 0 4px 14px rgba(185, 137, 36, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.65);
            font-weight: 800;
            transition: filter 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
        }
        .btn-gold:hover {
            filter: brightness(1.05);
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(185, 137, 36, 0.48), inset 0 1px 0 rgba(255, 255, 255, 0.75);
        }
    </style>
</head>
<body class="text-slate-800 min-h-screen flex flex-col">
    @php
        $navUser = auth()->user();
        $unreadNotifCount = $navUser
            ? \Illuminate\Support\Facades\Cache::remember('user_unread_notif_'.$navUser->id, 20, fn () => $navUser->platformNotifications()->where('is_read', false)->count())
            : 0;
    @endphp

    <!-- Top Navigation Bar -->
    <header class="bg-white/95 backdrop-blur border-b border-emerald-500/20 shadow-sm sticky top-0 z-30">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-3">
                <!-- Brand -->
                <div class="flex items-center gap-4 min-w-0">
                    <a href="{{ $navUser ? route('customer.dashboard') : route('home') }}" class="flex items-center gap-2 shrink-0">
                        @if(!empty($siteSettings?->website_logo_url))
                            <img src="{{ $siteSettings->website_logo_url }}" alt="{{ $siteSettings->website_name }}" class="h-10 max-w-[150px] object-contain rounded-lg">
                        @else
                            <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg shadow-sm">
                                {{ strtoupper(substr($siteSettings->website_name ?? 'T', 0, 1)) }}
                            </div>
                            <div class="whitespace-nowrap">
                                <div class="font-bold text-slate-900 leading-tight">{{ $siteSettings->website_name ?? 'Task Platform' }}</div>
                                <div class="text-[11px] text-slate-500 leading-tight">{{ $siteSettings->website_tagline ?? 'Web & App Workspace' }}</div>
                            </div>
                        @endif
                    </a>

                    @if($navUser)
                        <nav class="hidden md:flex items-center gap-0.5 text-[13px]">
                            <a href="{{ route('customer.dashboard') }}"
                               class="px-2.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs('customer.dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Dashboard
                            </a>
                            <a href="{{ route('customer.subscriptions.index') }}"
                               class="px-2.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs('customer.subscriptions.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Packages
                            </a>
                            <a href="{{ route('customer.tasks.index') }}"
                               class="px-2.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs('customer.tasks.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Tasks
                            </a>
                            <a href="{{ route('customer.submissions.index') }}"
                               class="px-2.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs('customer.submissions.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                My Submissions
                            </a>
                            <a href="{{ route('customer.wallet.index') }}"
                               class="px-2.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs('customer.wallet.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Wallet
                            </a>
                            <a href="{{ route('customer.referral.index') }}"
                               class="px-2.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs('customer.referral.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Referral
                            </a>
                            <a href="{{ route('customer.social.feed') }}"
                               class="px-2.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs('customer.social.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Community
                            </a>
                            <a href="{{ route('customer.leaderboard.index') }}"
                               class="px-2.5 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs('customer.leaderboard.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Leaderboard
                            </a>
                        </nav>

                        <!-- Freelancer | Client Mode Switcher -->
                        <div class="hidden xl:inline-flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200 text-xs font-semibold shrink-0">
                            <a href="{{ route('customer.dashboard') }}"
                               class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ !request()->routeIs('customer.client.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                                Freelancer
                            </a>
                            <a href="{{ route('customer.client.dashboard') }}"
                               class="px-3 py-1.5 rounded-lg whitespace-nowrap transition {{ request()->routeIs('customer.client.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                                Client
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Right Actions -->
                <div class="flex items-center gap-2.5 shrink-0">
                    @if($navUser)
                        <a href="{{ route('customer.wallet.index') }}"
                           class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold whitespace-nowrap hover:bg-emerald-100 transition">
                            <span>Wallet:</span>
                            <span>{{ $navUser->formatMoney((float) $navUser->wallet_balance) }}</span>
                        </a>

                        <a href="{{ route('customer.notifications.index') }}"
                           class="relative p-2 rounded-lg text-slate-600 hover:bg-slate-100 transition shrink-0" title="Notifications">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if($unreadNotifCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center">
                                    {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                                </span>
                            @endif
                        </a>

                        <div class="hidden sm:flex items-center gap-2.5 pl-2.5 border-l border-slate-200 shrink-0">
                            <a href="{{ route('customer.profile.index') }}" class="flex items-center gap-2 hover:opacity-80 transition whitespace-nowrap" title="My Profile">
                                @if($navUser->avatar_url)
                                    <img src="{{ $navUser->avatar_url }}" alt="{{ $navUser->name }}" class="w-8 h-8 rounded-full object-cover border border-indigo-200 shrink-0">
                                @else
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($navUser->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div class="text-left leading-tight">
                                    <div class="text-xs font-semibold text-slate-800 whitespace-nowrap flex items-center gap-1">
                                        <span>{{ $navUser->name }}</span>
                                        @if($navUser->kyc_verified)
                                            @include('partials.verified-badge')
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 whitespace-nowrap">{{ $navUser->kyc_verified ? 'Verified' : 'Profile / KYC' }}</div>
                                </div>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 whitespace-nowrap transition">
                                    Logout
                                </button>
                            </form>
                        </div>

                        <!-- Mobile Menu Button -->
                        <button type="button" onclick="document.getElementById('mobile-nav').classList.toggle('hidden')"
                                class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>
                    @else
                        <a href="{{ route('login') }}" class="px-4 py-2 text-sm font-medium text-slate-700 hover:text-indigo-600">
                            Login
                        </a>
                        <a href="{{ route('register') }}" class="btn-gold px-5 py-2 rounded-full text-sm">
                            Register
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Mobile Drawer -->
        @if($navUser)
            <div id="mobile-nav" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1 text-sm">
                <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $navUser->name }}</div>
                        <div class="text-xs text-slate-500">{{ $navUser->email }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                        {{ $navUser->formatMoney((float) $navUser->wallet_balance) }}
                    </span>
                </div>
                <a href="{{ route('customer.dashboard') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.dashboard') ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700' }}">Dashboard</a>
                <a href="{{ route('customer.subscriptions.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.subscriptions.*') ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700' }}">Packages & Subscription</a>
                <a href="{{ route('customer.tasks.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.tasks.*') ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700' }}">Tasks</a>
                <a href="{{ route('customer.submissions.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.submissions.*') ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700' }}">My Submissions</a>
                <a href="{{ route('customer.wallet.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.wallet.*') ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700' }}">Wallet</a>
                <a href="{{ route('customer.wallet.deposit_page') }}" class="block px-3 py-2 rounded-lg bg-emerald-50 text-emerald-700 font-bold">+ Deposit Money</a>
                <a href="{{ route('customer.wallet.withdraw_page') }}" class="block px-3 py-2 rounded-lg bg-slate-100 text-slate-900 font-bold">↗ Withdraw Money</a>
                <a href="{{ route('customer.kyc.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.kyc.*') ? 'bg-sky-50 text-sky-700 font-semibold' : 'text-sky-700 font-medium' }}">KYC Verification (Blue Tick)</a>
                <a href="{{ route('customer.support.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.support.*') ? 'bg-sky-50 text-sky-700 font-bold' : 'text-sky-700 font-semibold' }}">💬 Customer Support & Live Chat</a>
                <a href="{{ route('customer.referral.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.referral.*') ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700' }}">Referral & Commission</a>
                <a href="{{ route('customer.social.feed') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.social.*') ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-indigo-700 font-semibold' }}">🌐 Community Feed & Live Chat</a>
                <a href="{{ route('customer.social.friends') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.social.friends') ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700' }}">👥 Friends & Requests</a>
                <a href="{{ route('customer.leaderboard.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.leaderboard.*') ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700' }}">Leaderboard (Rank 1-10)</a>
                <a href="{{ route('customer.client.dashboard') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.client.*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-emerald-700 font-semibold' }}">Client Mode (Post Job)</a>
                <a href="{{ route('customer.notifications.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('customer.notifications.*') ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700' }}">Notifications ({{ $unreadNotifCount }})</a>
                <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-slate-100">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-rose-600 font-medium hover:bg-rose-50">Logout</button>
                </form>
            </div>
        @endif
    </header>

    <!-- Flash Alerts + Page Content -->
    <main class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        @if (session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5">
                <span class="font-bold">✓</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm flex items-start gap-2.5">
                <span class="font-bold">!</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @include('partials.toast-alert')

    @stack('scripts')
</body>
</html>
