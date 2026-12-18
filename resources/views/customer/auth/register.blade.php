@extends('customer.layouts.app')

@section('title', 'Customer Registration')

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
                <h1 class="text-2xl font-bold text-slate-900 mt-4">Join {{ $siteSettings->website_name ?? 'Task Platform' }}</h1>
                <p class="text-sm text-slate-500 mt-1">Register once to work on both Web & Mobile App</p>
            </div>

            <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus
                           placeholder="e.g. Rahim Uddin"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required
                           placeholder="you@example.com"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Phone Number</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required
                           placeholder="017XXXXXXXX"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="country" class="block text-sm font-medium text-slate-700 mb-1">Country (196 Countries)</label>
                    <select id="country" name="country" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @foreach($countries as $country)
                            <option value="{{ $country }}" @selected(old('country', 'Bangladesh') === $country)>{{ $country }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required minlength="6"
                           placeholder="Minimum 6 characters"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6"
                           placeholder="Re-enter password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="referral_code" class="block text-sm font-medium text-slate-700 mb-1">Referral Code (Optional)</label>
                    <input type="text" id="referral_code" name="referral_code" value="{{ old('referral_code', $prefillReferralCode ?? '') }}"
                           placeholder="e.g. REF10001"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 shadow-sm transition">
                    Create Account & Choose Package
                </button>
            </form>

            <p class="text-center text-sm text-slate-600 mt-6">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Sign In</a>
            </p>
        </div>
    </div>
@endsection
