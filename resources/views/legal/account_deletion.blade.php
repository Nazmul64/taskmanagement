@extends('customer.layouts.app')

@section('title', 'Account Deletion')

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-5">
    <div class="border-b border-slate-100 pb-4">
        <h1 class="text-2xl font-extrabold text-slate-900">Account & Data Deletion</h1>
        <p class="text-xs text-slate-500 mt-1">{{ $siteSettings->app_name ?? $siteSettings->website_name ?? 'Social Community Workspace' }}</p>
    </div>

    <div class="text-sm text-slate-700 space-y-3 leading-relaxed">
        <p>You can permanently delete your account at any time directly inside the mobile app or website:</p>
        <ol class="list-decimal pl-5 space-y-1.5">
            <li>Sign in to your account.</li>
            <li>Open <strong>My Profile</strong> (from the navigation menu or top-right profile link).</li>
            <li>Scroll to the <strong>Delete Account</strong> section, confirm your password, and tap <strong>Permanently Delete Account</strong>.</li>
        </ol>
        <p class="text-xs text-slate-500">Once confirmed, your profile, posts, login tokens, and personal access are permanently removed immediately.</p>
    </div>

    @auth
        <div class="pt-2">
            <a href="{{ route('customer.profile.index') }}#delete-account" class="inline-block px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                Go to Profile & Delete My Account
            </a>
        </div>
    @else
        <div class="pt-2">
            <a href="{{ route('login') }}" class="inline-block px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                Sign In to Delete Account
            </a>
        </div>
    @endauth
</div>
@endsection
