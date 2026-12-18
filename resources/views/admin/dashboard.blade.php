@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('header', 'Platform Overview')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-xl p-5 border border-slate-200">
        <p class="text-xs font-medium text-slate-500 uppercase">Total Users</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total_users'] }}</p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200">
        <p class="text-xs font-medium text-slate-500 uppercase">Active Subscriptions</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['active_subscriptions'] }}</p>
        <p class="text-xs text-slate-400 mt-1">{{ $stats['active_plans'] }} active packages</p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200">
        <p class="text-xs font-medium text-slate-500 uppercase">Pending Reviews</p>
        <p class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['pending_submissions'] }}</p>
        <p class="text-xs text-slate-400 mt-1">{{ $stats['pending_payments'] }} pending payments</p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200">
        <p class="text-xs font-medium text-slate-500 uppercase">Total Rewards Credited</p>
        <p class="text-2xl font-bold text-indigo-600 mt-1">৳{{ number_format($stats['total_rewards_credited'], 2) }}</p>
        <p class="text-xs text-slate-400 mt-1">{{ $stats['approved_submissions'] }} approved tasks</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Recent Task Submissions -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-semibold text-slate-800">Recent Task Submissions</h3>
            <a href="{{ route('admin.submissions.index') }}" class="text-xs text-indigo-600 hover:underline">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Task</th>
                        <th class="px-4 py-3">Reward</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentSubmissions as $sub)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $sub->user->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 truncate max-w-[180px]">{{ $sub->task->title ?? 'N/A' }}</td>
                            <td class="px-4 py-3">৳{{ number_format($sub->requested_reward, 2) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ $sub->status }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.submissions.show', $sub) }}" class="text-indigo-600 hover:underline text-xs font-medium">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">No submissions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pending Subscription Payments -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-semibold text-slate-800">Pending Subscription Payments</h3>
            <a href="{{ route('admin.subscriptions.index', ['tab' => 'pending']) }}" class="text-xs text-indigo-600 hover:underline">Manage</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Package</th>
                        <th class="px-4 py-3">TxID / Method</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pendingPayments as $payment)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $payment->user->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3">{{ $payment->plan->name ?? 'N/A' }} (৳{{ number_format($payment->amount, 0) }})</td>
                            <td class="px-4 py-3 text-xs">{{ strtoupper($payment->payment_method) }} • {{ $payment->transaction_id }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.subscriptions.payments.verify', $payment) }}" class="inline">
                                    @csrf
                                    <button class="bg-emerald-600 text-white px-2.5 py-1 rounded text-xs hover:bg-emerald-700">Verify</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No pending payments.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
