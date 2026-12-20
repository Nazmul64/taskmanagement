@extends('admin.layouts.app')

@section('title', 'Review KYC Submission')
@section('header', "KYC Review — {$kyc->full_name}")

@section('content')
<div class="space-y-6 max-w-5xl">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.kyc.index') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Back to KYC Queue</a>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $kyc->status === 'approved' ? 'bg-sky-100 text-sky-700' : ($kyc->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
            Status: {{ ucfirst($kyc->status) }}
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-white rounded-xl border border-slate-200 p-5 text-sm">
        <div>
            <div class="text-xs text-slate-500">Account User</div>
            <div class="font-bold text-slate-900 flex items-center gap-1 mt-0.5">
                <span>{{ $kyc->user?->name }}</span>
                @if($kyc->user?->kyc_verified)
                    @include('partials.verified-badge')
                @endif
            </div>
            <div class="text-xs text-slate-500">{{ $kyc->user?->email }} • {{ $kyc->user?->phone }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Country & Currency</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $kyc->user?->country }} ({{ $kyc->user?->preferred_currency }})</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Applicant Category & Document Type</div>
            <div class="font-semibold text-slate-900 mt-0.5 capitalize">{{ $kyc->applicant_category }} — {{ $kyc->document_type_label }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Full Name on Document / Number</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $kyc->full_name }} • <span class="font-mono text-indigo-700">{{ $kyc->document_number }}</span></div>
        </div>
    </div>

    <!-- Uploaded Documents -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-2">
            <div class="text-sm font-bold text-slate-800">Front / Primary Document Image</div>
            @if($kyc->front_image_url)
                <a href="{{ $kyc->front_image_url }}" target="_blank" class="block">
                    <img src="{{ $kyc->front_image_url }}" alt="KYC Front" class="w-full max-h-96 object-contain rounded-lg border border-slate-200 bg-slate-50">
                </a>
                <a href="{{ $kyc->front_image_url }}" target="_blank" class="text-xs text-indigo-600 hover:underline inline-block">Open Full Size ↗</a>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-2">
            <div class="text-sm font-bold text-slate-800">Back Document Image (Required for NID)</div>
            @if($kyc->back_image_url)
                <a href="{{ $kyc->back_image_url }}" target="_blank" class="block">
                    <img src="{{ $kyc->back_image_url }}" alt="KYC Back" class="w-full max-h-96 object-contain rounded-lg border border-slate-200 bg-slate-50">
                </a>
                <a href="{{ $kyc->back_image_url }}" target="_blank" class="text-xs text-indigo-600 hover:underline inline-block">Open Full Size ↗</a>
            @else
                <div class="h-48 rounded-lg border border-dashed border-slate-200 bg-slate-50 flex items-center justify-center text-xs text-slate-400">
                    No back image uploaded (optional for this document type).
                </div>
            @endif
        </div>
    </div>

    @if($kyc->rejection_reason)
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 text-sm text-rose-800">
            <strong>Last Rejection Reason:</strong> {{ $kyc->rejection_reason }}
        </div>
    @endif

    <!-- Approve / Reject Actions -->
    @if($kyc->status === 'pending')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <form method="POST" action="{{ route('admin.kyc.approve', $kyc) }}" class="bg-emerald-50 border border-emerald-200 rounded-xl p-5 flex flex-col justify-between gap-3">
                @csrf
                <div>
                    <h4 class="font-bold text-emerald-900">Approve & Grant Blue Tick Badge</h4>
                    <p class="text-xs text-emerald-700 mt-1">This immediately marks the user's account as KYC Verified and displays the Blue Tick checkmark across Website & App.</p>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold shadow-sm">
                    ✓ Approve KYC & Activate Blue Tick
                </button>
            </form>

            <form method="POST" action="{{ route('admin.kyc.reject', $kyc) }}" class="bg-rose-50 border border-rose-200 rounded-xl p-5 space-y-3">
                @csrf
                <h4 class="font-bold text-rose-900">Reject Submission</h4>
                <textarea name="rejection_reason" rows="2" required placeholder="Reason (e.g. Blurry NID photo, mismatching name)" class="w-full rounded-lg border border-rose-300 bg-white px-3 py-2 text-xs"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold shadow-sm">
                    ✕ Reject & Ask to Resubmit
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
