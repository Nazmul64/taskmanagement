@extends('customer.layouts.app')

@section('title', 'Sign In')

@section('content')
    <div class="max-w-md mx-auto py-8 sm:py-12">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-lg shadow-slate-200/50 p-7 sm:p-9">
            <div class="text-center mb-7">
                @if(!empty($siteSettings?->website_logo_url))
                    <img src="{{ $siteSettings->website_logo_url }}" alt="{{ $siteSettings->website_name }}" class="h-12 mx-auto object-contain">
                @else
                    <div class="w-11 h-11 rounded-xl bg-slate-900 text-white flex items-center justify-center font-bold text-lg mx-auto">
                        {{ strtoupper(substr($siteSettings->website_name ?? 'N', 0, 1)) }}
                    </div>
                @endif
                <h1 class="text-2xl font-bold text-slate-900 mt-4 tracking-tight">Sign in to your account</h1>
                <p class="text-sm text-slate-500 mt-1">Enter your email or phone number to continue</p>
            </div>

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5 uppercase tracking-wide">Email or Phone</label>
                    <input type="text" id="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="name@example.com or 017XXXXXXXX"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50/50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-600 transition">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">Password</label>
                        <a href="{{ route('password.forgot') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Forgot password?</a>
                    </div>
                    <input type="password" id="password" name="password" required
                           placeholder="Enter your password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50/50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-600 transition">
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-600 pt-0.5">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Keep me signed in</span>
                </label>

                <button type="submit"
                        class="w-full py-3 px-4 rounded-xl bg-slate-900 text-white font-semibold text-sm hover:bg-slate-800 shadow-sm transition">
                    Sign In
                </button>
            </form>

            <p class="text-center text-sm text-slate-600 mt-6 pt-5 border-t border-slate-100">
                New here?
                <a href="{{ route('register') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Create an account</a>
            </p>
        </div>
    </div>
@endsection
