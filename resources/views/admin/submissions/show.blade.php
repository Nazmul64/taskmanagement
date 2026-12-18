@extends('admin.layouts.app')

@section('title', 'Review Submission')
@section('header', "Review Submission: {$submission->submission_code}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left: Submission Details + Uploaded Evidence -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-lg text-slate-900">{{ $submission->task->title ?? 'N/A' }}</h3>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 uppercase">{{ $submission->status }}</span>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs bg-slate-50 p-3 rounded-lg">
                <div><span class="text-slate-500 block">User</span><strong>{{ $submission->user->name }}</strong></div>
                <div><span class="text-slate-500 block">Phone</span><strong>{{ $submission->user->phone ?? 'N/A' }}</strong></div>
                <div><span class="text-slate-500 block">Requested Reward</span><strong class="text-emerald-700">৳{{ number_format($submission->requested_reward, 2) }}</strong></div>
                <div><span class="text-slate-500 block">Submitted</span><strong>{{ $submission->submitted_at->format('d M Y H:i') }}</strong></div>
            </div>
            @if ($submission->user_notes)
                <div class="text-sm text-slate-700 bg-amber-50 border border-amber-200 p-3 rounded-lg">
                    <strong>User Notes:</strong> {{ $submission->user_notes }}
                </div>
            @endif

            <!-- Auto-Detection & Verification Telemetry -->
            @php $meta = $submission->verification_meta ?? []; @endphp
            <div class="border border-indigo-100 bg-indigo-50/50 rounded-lg p-3.5 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-800">Auto-Detection Telemetry</span>
                    @if ($submission->is_free_trial)
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold">Free Trial Task (Withdrawal Locked Until Package)</span>
                    @elseif ($submission->userSubscription?->plan)
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-semibold">Package: {{ $submission->userSubscription->plan->name }}</span>
                    @endif
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
                    <div class="bg-white rounded p-2 border border-indigo-100">
                        <span class="text-slate-400 block">Platform</span>
                        <strong class="text-slate-800">{{ ucfirst($meta['detected_platform'] ?? 'Website') }}</strong>
                    </div>
                    <div class="bg-white rounded p-2 border border-indigo-100">
                        <span class="text-slate-400 block">Action Link Opened</span>
                        <strong class="{{ !empty($meta['action_opened_at']) ? 'text-emerald-700' : 'text-rose-600' }}">
                            {{ !empty($meta['action_opened_at']) ? 'Detected ✓' : 'Not Detected' }}
                        </strong>
                    </div>
                    <div class="bg-white rounded p-2 border border-indigo-100">
                        <span class="text-slate-400 block">Watch / Stay Time</span>
                        @php
                            $reqSec = (int) ($meta['required_stay_seconds'] ?? $submission->task?->required_stay_seconds ?? 0);
                            $actSec = (int) ($meta['actual_stay_seconds'] ?? $submission->actual_stay_seconds ?? 0);
                        @endphp
                        <strong class="{{ ($reqSec <= 0 || $actSec >= $reqSec) ? 'text-emerald-700' : 'text-rose-600' }}">
                            {{ $actSec }}s {{ $reqSec > 0 ? "/ {$reqSec}s" : '' }}
                        </strong>
                    </div>
                    <div class="bg-white rounded p-2 border border-indigo-100">
                        <span class="text-slate-400 block">Screenshot Hash</span>
                        @if (!empty($meta['duplicate_screenshot_detected']))
                            <strong class="text-rose-600">⚠ Duplicate Found!</strong>
                        @else
                            <strong class="text-emerald-700">Unique ✓</strong>
                        @endif
                    </div>
                </div>
                @if (!empty($meta['requires_ad_click']))
                    <div class="text-xs bg-white rounded p-2 border border-indigo-100 flex items-center justify-between">
                        <span class="text-slate-500">Post-Timer Sponsored Ad Click</span>
                        <strong class="{{ !empty($meta['ad_clicked_at']) ? 'text-emerald-700' : 'text-rose-600' }}">
                            {{ !empty($meta['ad_clicked_at']) ? 'Clicked & Verified ✓' : 'Not Clicked' }}
                        </strong>
                    </div>
                @endif
            </div>
        </div>

        <!-- Uploaded Screenshots / PDFs -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-800 mb-3">Uploaded Evidence ({{ $submission->evidences->count() }})</h3>
            @if ($submission->evidences->isEmpty())
                <p class="text-sm text-slate-400">No file evidence uploaded (e.g. Website Visit Timer task).</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($submission->evidences as $ev)
                        <div class="border border-slate-200 rounded-lg p-3">
                            @if ($ev->evidence_type === 'pdf')
                                <a href="{{ asset('storage/'.$ev->file_path) }}" target="_blank" class="text-indigo-600 font-medium underline text-sm">
                                    Open PDF: {{ $ev->original_name }} ({{ $ev->file_size_kb }} KB)
                                </a>
                            @else
                                <a href="{{ asset('storage/'.$ev->file_path) }}" target="_blank">
                                    <img src="{{ asset('storage/'.$ev->file_path) }}" alt="{{ $ev->original_name }}" class="w-full h-64 object-contain bg-slate-50 rounded">
                                </a>
                                <p class="text-xs text-slate-500 mt-2 truncate">{{ $ev->original_name }} ({{ $ev->file_size_kb }} KB)</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Previous Submission History -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-800 mb-3">User's Previous Submission History</h3>
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-3 py-2">Code</th>
                        <th class="px-3 py-2">Task</th>
                        <th class="px-3 py-2">Reward</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($previousSubmissions as $prev)
                        <tr>
                            <td class="px-3 py-2 font-mono">{{ $prev->submission_code }}</td>
                            <td class="px-3 py-2">{{ $prev->task->title ?? 'N/A' }}</td>
                            <td class="px-3 py-2">৳{{ number_format($prev->requested_reward, 2) }}</td>
                            <td class="px-3 py-2">{{ $prev->status }}</td>
                            <td class="px-3 py-2">{{ $prev->submitted_at->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-4 text-center text-slate-400">No previous submissions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right: Admin Actions -->
    <div class="space-y-4">
        @if ($submission->reward_credited)
            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-5 text-sm text-emerald-800">
                <strong>Approved & Credited</strong>
                <p class="mt-1">৳{{ number_format($submission->approved_reward, 2) }} was credited on {{ $submission->reward_credited_at?->format('d M Y H:i') }}. Duplicate crediting is permanently locked.</p>
            </div>
        @else
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                <h3 class="font-semibold text-slate-800">Admin Review Actions</h3>

                @if ($submission->status === 'pending')
                    <form method="POST" action="{{ route('admin.submissions.under_review', $submission) }}">
                        @csrf
                        <button class="w-full bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium py-2 rounded-lg">
                            Mark as Under Review
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.submissions.approve', $submission) }}" class="space-y-2 border-t pt-4">
                    @csrf
                    <label class="block text-xs font-medium text-slate-600">Approve Reward (BDT)</label>
                    <input type="number" step="0.01" name="approved_reward" value="{{ $submission->requested_reward }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input type="text" name="notes" placeholder="Optional approval note" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 rounded-lg">
                        Approve & Credit Wallet
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.submissions.resubmit', $submission) }}" class="space-y-2 border-t pt-4">
                    @csrf
                    <label class="block text-xs font-medium text-amber-700">Request Resubmission Reason *</label>
                    <textarea name="reason" rows="2" required placeholder="e.g. Screenshot is blurry, please upload clear proof" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <button class="w-full bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold py-2 rounded-lg">
                        Request Resubmission
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.submissions.reject', $submission) }}" class="space-y-2 border-t pt-4">
                    @csrf
                    <label class="block text-xs font-medium text-rose-700">Rejection Reason *</label>
                    <textarea name="reason" rows="2" required placeholder="Explain why this submission is rejected" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <button class="w-full bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold py-2 rounded-lg">
                        Reject Submission
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
