@extends('customer.layouts.app')

@section('title', 'Customer Login')

@section('content')
    <div class="max-w-md mx-auto py-8">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
            <div class="text-center mb-6">
                @if(!empty($siteSettings?->website_logo_url))
                    <img src="{{ $siteSettings->website_logo_url }}" alt="{{ $siteSettings->website_name }}" class="h-14 mx-auto object-contain">
                @else
                    <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-bold text-xl mx-auto shadow-sm">
                        {{ strtoupper(substr($siteSettings->website_name ?? 'T', 0, 1)) }}
                    </div>
                @endif
                <h1 class="text-2xl font-bold text-slate-900 mt-4">Welcome to {{ $siteSettings->website_name ?? 'Task Platform' }}</h1>
                <p class="text-sm text-slate-500 mt-1">Sign in with your email or phone number</p>
            </div>

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email or Phone Number</label>
                    <input type="text" id="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="user@example.com or 017XXXXXXXX"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                           placeholder="••••••••"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Remember me</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 shadow-sm transition">
                    Sign In
                </button>
            </form>

            <p class="text-center text-sm text-slate-600 mt-6">
                Don't have an account?
                <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Create Account</a>
            </p>
        </div>
    </div>
@endsection
