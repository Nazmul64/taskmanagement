@extends('customer.layouts.app')

@section('title', 'Client Dashboard')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Client Dashboard</h1>
            <p class="text-sm text-slate-500 mt-0.5">Post micro-jobs using your wallet balance and track worker submissions.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('customer.wallet.statement') }}"
               class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                View Statement
            </a>
            <a href="{{ route('customer.wallet.index') }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                + Deposit
            </a>
            <a href="{{ route('customer.client.jobs.create') }}"
               class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                + Post Job
            </a>
        </div>
    </div>

    <!-- Wallet Overview -->
    <div class="space-y-2">
        <div class="text-sm font-bold text-slate-800">Wallet Overview</div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Available Balance</div>
                <div class="text-2xl font-extrabold text-blue-600 mt-1.5">৳{{ number_format((float) $user->wallet_balance, 2) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Locked in Jobs (Pending Approval)</div>
                <div class="text-2xl font-extrabold text-amber-600 mt-1.5">৳{{ number_format((float) $user->client_locked_balance, 2) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Total Spent</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1.5">৳{{ number_format((float) $user->client_total_spent, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Jobs Overview -->
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <div class="text-sm font-bold text-slate-800">Jobs</div>
            <a href="{{ route('customer.client.jobs') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View My Jobs →</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Active Live Jobs</div>
                <div class="text-2xl font-extrabold text-emerald-600 mt-1.5">{{ $activeJobs }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Pending Reviews / Admin Approval</div>
                <div class="text-2xl font-extrabold text-amber-600 mt-1.5">{{ $pendingReviews + $pendingAdminJobs }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Expiring Soon</div>
                <div class="text-2xl font-extrabold text-rose-600 mt-1.5">{{ $expiringSoon }}</div>
            </div>
        </div>
    </div>

    <!-- Recent Activity + Side Stats -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 font-bold text-slate-900 text-sm">Recent Posted Jobs</div>
            @if($recentJobs->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    No jobs posted yet.
                    <a href="{{ route('customer.client.jobs.create') }}" class="text-emerald-600 font-semibold hover:underline">Post your first Micro-Job →</a>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($recentJobs as $job)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4 text-sm">
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-900 truncate">{{ $job->title }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $job->category?->name }} {{ $job->subcategory_name ? '› '.$job->subcategory_name : '' }}
                                    • {{ $job->location_type === 'international' ? 'International' : count($job->target_countries ?? []).' Countries' }}
                                    • {{ $job->submissions_count }}/{{ $job->worker_limit ?? '∞' }} workers
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-bold text-slate-900">৳{{ number_format((float) $job->total_budget, 2) }}</div>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $job->approval_status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($job->approval_status === 'pending_admin' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                    {{ str_replace('_', ' ', ucfirst($job->approval_status)) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 text-center shadow-sm">
                <div class="text-2xl font-extrabold text-slate-900">{{ $totalJobs }}</div>
                <div class="text-xs text-slate-500">Total Jobs (Limit: {{ $user->client_max_active_jobs ?: 5 }})</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 text-center shadow-sm">
                <div class="text-2xl font-extrabold text-slate-900">{{ $totalSubmissions }}</div>
                <div class="text-xs text-slate-500">Submissions</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 text-center shadow-sm">
                <div class="text-2xl font-extrabold text-emerald-600">{{ $completionRate }}%</div>
                <div class="text-xs text-slate-500">Completion Rate</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 text-center shadow-sm">
                <div class="text-2xl font-extrabold text-slate-900">৳{{ number_format($avgCost, 2) }}</div>
                <div class="text-xs text-slate-500">Avg Cost / Job</div>
            </div>
        </div>
    </div>
@endsection
