@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('header', 'Platform Overview')

@section('content')
<!-- Financial & Package Accounting Summary (Website + Mobile App Combined) -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-4">
    <a href="{{ route('admin.wallet.index', ['tab' => 'deposits']) }}" class="block bg-gradient-to-br from-emerald-600 to-teal-700 text-white rounded-xl p-4 sm:p-5 shadow-sm hover:shadow-md transition">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-emerald-100">Total Deposit (Approved)</p>
            <span class="px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-bold shrink-0">{{ $stats['approved_deposits_count'] }} tx</span>
        </div>
        <p class="text-xl sm:text-2xl font-extrabold mt-1">৳{{ number_format($stats['total_deposits'], 2) }}</p>
        <div class="mt-2 pt-2 border-t border-white/15 flex flex-wrap items-center justify-between gap-1 text-[11px] text-emerald-100">
            <span>Today: <strong>৳{{ number_format($stats['today_deposits'], 0) }}</strong></span>
            <span>Pending: <strong>৳{{ number_format($stats['pending_deposits_amount'], 0) }}</strong> ({{ $stats['pending_deposits_count'] }})</span>
        </div>
    </a>

    <a href="{{ route('admin.wallet.index', ['tab' => 'withdrawals']) }}" class="block bg-gradient-to-br from-rose-600 to-orange-600 text-white rounded-xl p-4 sm:p-5 shadow-sm hover:shadow-md transition">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-rose-100">Total Withdraw (Approved)</p>
            <span class="px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-bold shrink-0">{{ $stats['approved_withdrawals_count'] }} tx</span>
        </div>
        <p class="text-xl sm:text-2xl font-extrabold mt-1">৳{{ number_format($stats['total_withdrawals'], 2) }}</p>
        <div class="mt-2 pt-2 border-t border-white/15 flex flex-wrap items-center justify-between gap-1 text-[11px] text-rose-100">
            <span>Today: <strong>৳{{ number_format($stats['today_withdrawals'], 0) }}</strong></span>
            <span>Pending: <strong>৳{{ number_format($stats['pending_withdrawals_amount'], 0) }}</strong> ({{ $stats['pending_withdrawals_count'] }})</span>
        </div>
    </a>

    <a href="{{ route('admin.subscriptions.index') }}" class="block bg-gradient-to-br from-indigo-600 to-violet-700 text-white rounded-xl p-4 sm:p-5 shadow-sm hover:shadow-md transition">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-indigo-100">Total Packages Bought</p>
            <span class="px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-bold shrink-0">Today: {{ $stats['today_packages_bought'] }}</span>
        </div>
        <p class="text-xl sm:text-2xl font-extrabold mt-1">{{ number_format($stats['total_packages_bought']) }} <span class="text-sm font-semibold text-indigo-200">(৳{{ number_format($stats['total_package_revenue'], 0) }})</span></p>
        <div class="mt-2 pt-2 border-t border-white/15 flex flex-wrap items-center justify-between gap-1 text-[11px] text-indigo-100">
            <span>Active Now: <strong>{{ $stats['active_subscriptions'] }}</strong></span>
            <span>Today Sales: <strong>৳{{ number_format($stats['today_package_revenue'], 0) }}</strong></span>
        </div>
    </a>

    <div class="bg-gradient-to-br from-amber-500 to-yellow-600 text-slate-950 rounded-xl p-4 sm:p-5 shadow-sm">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wide text-amber-950/80">Withdraw Commission Profit</p>
            <span class="px-2 py-0.5 rounded-full bg-slate-950/15 text-slate-950 text-[10px] font-extrabold shrink-0">Avg {{ number_format($stats['avg_withdraw_commission_percent'], 2) }}%</span>
        </div>
        <p class="text-xl sm:text-2xl font-extrabold mt-1">৳{{ number_format($stats['total_withdraw_commission'], 2) }}</p>
        <div class="mt-2 pt-2 border-t border-slate-950/15 flex flex-wrap items-center justify-between gap-1 text-[11px] font-medium text-amber-950">
            <span>Today: <strong>৳{{ number_format($stats['today_withdraw_commission'], 2) }}</strong></span>
            <span>Pending: <strong>৳{{ number_format($stats['pending_withdraw_commission'], 2) }}</strong></span>
        </div>
    </div>
</div>

<!-- Net Cash Flow & Platform Summary Strip -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4 mb-6">
    <div class="bg-gradient-to-br from-slate-800 to-slate-950 text-white rounded-xl p-4 sm:p-5 shadow-sm sm:col-span-2 lg:col-span-1">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-300">Net Balance (In − Out)</p>
        <p class="text-xl font-extrabold mt-1 {{ $stats['net_cash_flow'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
            ৳{{ number_format($stats['net_cash_flow'], 2) }}
        </p>
        <p class="text-[11px] text-slate-400 mt-1">Users Hold: ৳{{ number_format($stats['total_user_wallet_balance'], 0) }}</p>
    </div>
    <a href="{{ route('admin.users.index') }}" class="block bg-white rounded-xl p-4 sm:p-5 border border-slate-200 hover:border-indigo-400 hover:shadow-sm transition">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-medium text-slate-500 uppercase">Total Users</p>
            <span class="text-[11px] font-semibold text-indigo-600">Manage →</span>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">{{ $stats['total_users'] }}</p>
        <p class="text-xs text-slate-400 mt-1">Web & App synced</p>
    </a>
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200">
        <p class="text-xs font-medium text-slate-500 uppercase">Active Subscriptions</p>
        <p class="text-xl sm:text-2xl font-bold text-emerald-600 mt-1">{{ $stats['active_subscriptions'] }}</p>
        <p class="text-xs text-slate-400 mt-1">{{ $stats['active_plans'] }} active packages</p>
    </div>
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200">
        <p class="text-xs font-medium text-slate-500 uppercase">Pending Reviews</p>
        <p class="text-xl sm:text-2xl font-bold text-amber-600 mt-1">{{ $stats['pending_submissions'] }}</p>
        <p class="text-xs text-slate-400 mt-1">{{ $stats['pending_payments'] }} pending payments</p>
    </div>
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200">
        <p class="text-xs font-medium text-slate-500 uppercase">Total Rewards Credited</p>
        <p class="text-xl sm:text-2xl font-bold text-indigo-600 mt-1">৳{{ number_format($stats['total_rewards_credited'], 2) }}</p>
        <p class="text-xs text-slate-400 mt-1">{{ $stats['approved_submissions'] }} approved tasks</p>
    </div>
</div>

<!-- Recent Deposits & Withdrawals -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-semibold text-slate-800">Recent Deposits (App & Website)</h3>
            <a href="{{ route('admin.wallet.index', ['tab' => 'deposits']) }}" class="text-xs text-emerald-600 font-semibold hover:underline">Manage Deposits →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Method</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentDeposits as $dep)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $dep->user->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $dep->payment_method_name }}</td>
                            <td class="px-4 py-3 font-semibold text-emerald-700">৳{{ number_format((float) $dep->amount, 2) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $dep->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($dep->status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                    {{ ucfirst($dep->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No deposits yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-semibold text-slate-800">Recent Withdrawals (App & Website)</h3>
            <a href="{{ route('admin.wallet.index', ['tab' => 'withdrawals']) }}" class="text-xs text-rose-600 font-semibold hover:underline">Manage Withdrawals →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Method</th>
                        <th class="px-3 sm:px-4 py-3 whitespace-nowrap">Amount</th>
                        <th class="px-3 sm:px-4 py-3 whitespace-nowrap">Fee (%)</th>
                        <th class="px-3 sm:px-4 py-3 whitespace-nowrap">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentWithdrawals as $wd)
                        <tr>
                            <td class="px-3 sm:px-4 py-3 font-medium whitespace-nowrap">{{ $wd->user->name ?? 'N/A' }}</td>
                            <td class="px-3 sm:px-4 py-3 text-xs text-slate-600 whitespace-nowrap">{{ $wd->payment_method_name }}</td>
                            <td class="px-3 sm:px-4 py-3 font-semibold text-rose-700 whitespace-nowrap">৳{{ number_format((float) $wd->requested_amount, 2) }} <span class="text-[11px] font-normal text-slate-400">(Net ৳{{ number_format((float) $wd->net_payable_amount, 0) }})</span></td>
                            <td class="px-3 sm:px-4 py-3 text-xs font-bold text-amber-700 whitespace-nowrap">৳{{ number_format((float) $wd->commission_amount, 2) }} <span class="text-[10px] font-normal text-slate-500">({{ rtrim(rtrim(number_format((float) $wd->commission_percent, 2), '0'), '.') }}%)</span></td>
                            <td class="px-3 sm:px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $wd->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($wd->status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                    {{ ucfirst($wd->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">No withdrawals yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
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
