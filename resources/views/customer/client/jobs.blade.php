@extends('customer.layouts.app')

@section('title', 'My Posted Jobs')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">My Posted Jobs (Client)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Track approval status, budget, and worker completion progress.</p>
        </div>
        <a href="{{ route('customer.client.jobs.create') }}"
           class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm self-start sm:self-auto">
            + Post New Job
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3">Job & Category</th>
                    <th class="px-5 py-3">Location</th>
                    <th class="px-5 py-3">Workers</th>
                    <th class="px-5 py-3">Total Budget</th>
                    <th class="px-5 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($jobs as $job)
                    <tr>
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-slate-900">{{ $job->title }}</div>
                            <div class="text-xs text-slate-500">{{ $job->category?->name }} {{ $job->subcategory_name ? '› '.$job->subcategory_name : '' }}</div>
                            @if($job->admin_rejection_reason)
                                <div class="text-xs text-rose-600 mt-1">Rejected: {{ $job->admin_rejection_reason }} (Refunded)</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-600">
                            {{ $job->location_type === 'international' ? '🌐 International' : '📍 '.count($job->target_countries ?? []).' Countries' }}
                        </td>
                        <td class="px-5 py-3.5 text-xs font-semibold">
                            {{ $job->approved_submissions_count }} approved / {{ $job->worker_limit ?? '∞' }}
                        </td>
                        <td class="px-5 py-3.5 font-bold text-slate-900">
                            ৳{{ number_format((float) $job->total_budget, 2) }}
                            <div class="text-[11px] font-normal text-slate-400">৳{{ number_format((float) $job->reward_amount, 2) }}/worker</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $job->approval_status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($job->approval_status === 'pending_admin' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                {{ $job->approval_status === 'approved' ? 'Live' : str_replace('_', ' ', ucfirst($job->approval_status)) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">You haven't posted any jobs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($jobs->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $jobs->links() }}</div>
        @endif
    </div>
@endsection
