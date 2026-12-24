@extends('customer.layouts.app')

@section('title', 'Privacy Policy')

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-5">
    <div class="border-b border-slate-100 pb-4">
        <h1 class="text-2xl font-extrabold text-slate-900">Privacy Policy</h1>
        <p class="text-xs text-slate-500 mt-1">{{ $siteSettings->app_name ?? $siteSettings->website_name ?? 'Social Community Workspace' }} — Social Community & Workspace</p>
    </div>

    <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $siteSettings->effective_privacy_policy }}</div>

    @if(!empty(trim((string) $siteSettings->terms_of_service)))
        <div class="pt-6 border-t border-slate-200 space-y-3">
            <h2 class="text-xl font-bold text-slate-900">Terms of Service</h2>
            <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $siteSettings->terms_of_service }}</div>
        </div>
    @endif

    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
        <span>Need to remove your account and data?</span>
        <a href="{{ url('/account-deletion') }}" class="text-rose-600 font-bold hover:underline">Request Account Deletion →</a>
    </div>
</div>
@endsection
