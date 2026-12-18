@extends('customer.layouts.app')

@section('title', 'Earn Rewards Completing Daily Tasks')

@section('content')
    <!-- Hero Section -->
    <section class="bg-gradient-to-br from-indigo-600 via-indigo-700 to-slate-900 rounded-3xl p-8 sm:p-12 text-white shadow-lg">
        <div class="max-w-3xl">
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/15 text-indigo-100 text-xs font-semibold tracking-wide mb-4">
                Web & Mobile App Synced • Single Account
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                Complete Daily Tasks, Upload Proof & Earn Rewards Directly on the Web
            </h1>
            <p class="mt-4 text-indigo-100 text-base sm:text-lg leading-relaxed">
                Register your account, choose a subscription package that fits your daily goals, complete tasks, submit your screenshot for Admin review, and track your wallet balance in real time.
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                @auth
                    <a href="{{ route('customer.dashboard') }}"
                       class="px-6 py-3 rounded-xl bg-white text-indigo-700 font-bold text-sm hover:bg-indigo-50 shadow transition">
                        Go to My Dashboard →
                    </a>
                    <a href="{{ route('customer.tasks.index') }}"
                       class="px-6 py-3 rounded-xl bg-indigo-500/40 border border-white/25 text-white font-semibold text-sm hover:bg-indigo-500/60 transition">
                        Browse Tasks
                    </a>
                @else
                    <a href="{{ route('register') }}"
                       class="px-6 py-3 rounded-xl bg-white text-indigo-700 font-bold text-sm hover:bg-indigo-50 shadow transition">
                        Create Free Account →
                    </a>
                    <a href="{{ route('login') }}"
                       class="px-6 py-3 rounded-xl bg-indigo-500/40 border border-white/25 text-white font-semibold text-sm hover:bg-indigo-500/60 transition">
                        Sign In
                    </a>
                @endauth
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="space-y-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2 class="text-2xl font-bold text-slate-900">How It Works</h2>
            <p class="text-sm text-slate-500 mt-1">Same exact workflow as the mobile app — right from your browser.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center mb-3">1</div>
                <h3 class="font-semibold text-slate-900">Register & Login</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Create an account with your name, email, and phone number. Use the same account on both web and app.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center mb-3">2</div>
                <h3 class="font-semibold text-slate-900">Buy Subscription Package</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Select any active package, pay via bKash/Nagad/Rocket/Bank, and submit your Transaction ID & proof.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-amber-100 text-amber-700 font-bold flex items-center justify-center mb-3">3</div>
                <h3 class="font-semibold text-slate-900">Complete Tasks & Upload Screenshot</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Follow task instructions, finish the timer if required, and upload your screenshot/PDF proof.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-purple-100 text-purple-700 font-bold flex items-center justify-center mb-3">4</div>
                <h3 class="font-semibold text-slate-900">Admin Review & Wallet Credit</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Your submission goes to Admin review. Once approved, rewards are instantly credited to your wallet.</p>
            </div>
        </div>
    </section>

    <!-- Dynamic Subscription Packages -->
    <section id="packages" class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">Available Subscription Packages</h2>
                <p class="text-sm text-slate-500 mt-1">All packages are dynamically synced with the platform.</p>
            </div>
            @auth
                <a href="{{ route('customer.subscriptions.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                    Manage My Subscription →
                </a>
            @endauth
        </div>

        @if($plans->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                No active subscription packages are available right now. Please check back later.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($plans as $plan)
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition flex flex-col overflow-hidden">
                        @if($plan->image_url)
                            <img src="{{ $plan->image_url }}" alt="{{ $plan->name }}" class="w-full h-40 object-cover">
                        @endif
                        <div class="p-6 flex-1 flex flex-col">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h3>
                                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold shrink-0">
                                    {{ $plan->duration_label }}
                                </span>
                            </div>

                            <div class="mt-3 flex items-baseline gap-1">
                                <span class="text-3xl font-extrabold text-slate-900">৳{{ number_format((float) $plan->price_bdt, 2) }}</span>
                                <span class="text-xs text-slate-500">/ {{ $plan->duration_label }}</span>
                            </div>

                            @if((float) $plan->profit_percentage > 0)
                                <div class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs">
                                    <div class="flex items-center justify-between text-emerald-800 font-semibold">
                                        <span>Extra Profit ({{ rtrim(rtrim(number_format((float) $plan->profit_percentage, 2), '0'), '.') }}%)</span>
                                        <span>+৳{{ number_format($plan->profit_amount, 2) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-indigo-800 font-bold mt-1">
                                        <span>Total Return</span>
                                        <span>৳{{ number_format($plan->total_return_amount, 2) }}</span>
                                    </div>
                                </div>
                            @endif

                            @if($plan->description)
                                <p class="mt-3 text-sm text-slate-600">{{ $plan->description }}</p>
                            @endif

                            <ul class="mt-4 space-y-2 text-sm text-slate-700 border-t border-slate-100 pt-4">
                                <li class="flex items-center justify-between">
                                    <span class="text-slate-500">Daily Task Limit</span>
                                    <span class="font-semibold">{{ $plan->daily_task_limit }} tasks/day</span>
                                </li>
                                @if($plan->total_task_limit)
                                    <li class="flex items-center justify-between">
                                        <span class="text-slate-500">Total Task Limit</span>
                                        <span class="font-semibold">{{ $plan->total_task_limit }} tasks</span>
                                    </li>
                                @endif
                                @if($plan->max_daily_reward)
                                    <li class="flex items-center justify-between">
                                        <span class="text-slate-500">Max Daily Reward</span>
                                        <span class="font-semibold text-emerald-600">৳{{ number_format((float) $plan->max_daily_reward, 2) }}</span>
                                    </li>
                                @endif
                                <li class="flex items-center justify-between">
                                    <span class="text-slate-500">Min Withdrawal</span>
                                    <span class="font-semibold">৳{{ number_format((float) $plan->min_withdrawal_eligibility, 2) }}</span>
                                </li>
                                @foreach($plan->features as $feature)
                                    <li class="flex items-center justify-between">
                                        <span class="text-slate-500">{{ $feature->feature_label }}</span>
                                        <span class="font-medium text-slate-800">{{ $feature->feature_value }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-6 pt-4 border-t border-slate-100">
                                @auth
                                    <a href="{{ route('customer.subscriptions.index', ['plan' => $plan->id]) }}"
                                       class="block w-full text-center px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                                        Select Package
                                    </a>
                                @else
                                    <a href="{{ route('register') }}"
                                       class="block w-full text-center px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                                        Register to Purchase
                                    </a>
                                @endauth
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
