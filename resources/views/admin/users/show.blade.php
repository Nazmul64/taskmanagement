@extends('admin.layouts.app')

@section('title', "Manage User: {$user->name}")
@section('header', "User Details: {$user->name}")

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-slate-600 hover:text-indigo-600">← Back to Total Users</a>
    <div class="flex items-center gap-2">
        @if($user->is_active)
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">● Active Account</span>
        @else
            <span class="px-3 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-bold">✕ Blocked Account</span>
        @endif
        <form method="POST" action="{{ route('admin.users.toggle_block', $user) }}"
              onsubmit="return confirm('{{ $user->is_active ? 'Block this user? They will immediately be logged out from Website & App.' : 'Unblock this user?' }}')">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-bold text-white {{ $user->is_active ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                {{ $user->is_active ? 'Block User' : 'Unblock User' }}
            </button>
        </form>
    </div>
</div>

<!-- Profile & KPI Cards -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4">
        @if($user->avatar_url)
            <img src="{{ $user->avatar_url }}" class="w-16 h-16 rounded-full object-cover border border-slate-200 shrink-0">
        @else
            <div class="w-16 h-16 rounded-full bg-indigo-100 text-indigo-700 font-extrabold text-2xl flex items-center justify-center shrink-0">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
        @endif
        <div class="min-w-0 space-y-1">
            <div class="font-bold text-slate-900 text-lg flex items-center gap-1.5 flex-wrap">
                <span>{{ $user->name }}</span>
                @if($user->kyc_verified)
                    @include('partials.verified-badge')
                @endif
            </div>
            <div class="text-xs text-slate-600 break-all">{{ $user->email }}</div>
            <div class="text-xs text-slate-500 font-mono">{{ $user->phone }}</div>
            <div class="text-xs text-slate-500">{{ $user->country ?? 'Bangladesh' }} • Currency: <strong>{{ $user->preferred_currency }}</strong></div>
            <div class="text-[11px] text-slate-400 font-mono">Joined: {{ $user->created_at?->format('d M Y') }} • Ref: {{ $user->referral_code ?? '—' }}</div>
        </div>
    </div>

    <!-- Balance Adjustment Card (+/-) -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h3 class="font-bold text-slate-900">Adjust Main Wallet Balance (+ / −)</h3>
                <p class="text-xs text-slate-500">Directly add or deduct balance. Every change is logged in Wallet Ledger & Admin Audit Log.</p>
            </div>
            <div class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-2 text-right">
                <div class="text-[10px] font-bold uppercase text-emerald-700">Current Balance</div>
                <div class="text-xl font-extrabold text-emerald-700">৳{{ number_format((float) $user->wallet_balance, 2) }}</div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.users.adjust_balance', $user) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-700 mb-1">Action *</label>
                <select name="direction" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold">
                    <option value="credit">+ Add Money (Increase)</option>
                    <option value="debit">− Deduct Money (Decrease)</option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-700 mb-1">Amount (BDT) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" required placeholder="e.g. 500" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-4">
                <label class="block text-xs font-medium text-slate-700 mb-1">Note / Reason</label>
                <input type="text" name="description" placeholder="e.g. Bonus / Deposit correction" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold py-2 px-4 rounded-lg">
                    Update
                </button>
            </div>
        </form>
    </div>
</div>

<!-- User Stats Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <div class="bg-white rounded-xl p-4 border border-slate-200">
        <p class="text-[11px] font-medium text-slate-500 uppercase">Total Deposited</p>
        <p class="text-xl font-bold text-emerald-600 mt-1">৳{{ number_format($stats['total_deposited'], 2) }}</p>
    </div>
    <div class="bg-white rounded-xl p-4 border border-slate-200">
        <p class="text-[11px] font-medium text-slate-500 uppercase">Total Withdrawn</p>
        <p class="text-xl font-bold text-rose-600 mt-1">৳{{ number_format($stats['total_withdrawn'], 2) }}</p>
    </div>
    <div class="bg-white rounded-xl p-4 border border-slate-200">
        <p class="text-[11px] font-medium text-slate-500 uppercase">Active Packages</p>
        <p class="text-xl font-bold text-indigo-600 mt-1">{{ $stats['active_subscriptions'] }}</p>
    </div>
    <div class="bg-white rounded-xl p-4 border border-slate-200">
        <p class="text-[11px] font-medium text-slate-500 uppercase">Total Packages Bought</p>
        <p class="text-xl font-bold text-slate-900 mt-1">{{ $stats['total_subscriptions'] }}</p>
    </div>
</div>

<!-- Wallet Transactions & Subscriptions -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 font-semibold text-slate-800">Recent Wallet Ledger</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5">Type / Description</th>
                        <th class="px-4 py-2.5">Amount</th>
                        <th class="px-4 py-2.5">After</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-800">{{ ucfirst(str_replace('_', ' ', $tx->type)) }}</div>
                                <div class="text-slate-500 truncate max-w-[230px]">{{ $tx->description }}</div>
                            </td>
                            <td class="px-4 py-2.5 font-bold whitespace-nowrap {{ $tx->direction === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $tx->direction === 'credit' ? '+' : '-' }}৳{{ number_format((float) $tx->amount, 2) }}
                            </td>
                            <td class="px-4 py-2.5 font-mono text-slate-600 whitespace-nowrap">৳{{ number_format((float) $tx->balance_after, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-slate-400">No wallet transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 font-semibold text-slate-800">User Subscriptions</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5">Package</th>
                        <th class="px-4 py-2.5">Amount</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($subscriptions as $sub)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $sub->plan->name ?? 'N/A' }}</div>
                                <div class="text-slate-500">{{ $sub->expiration_date?->format('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-2.5 font-semibold whitespace-nowrap">৳{{ number_format((float) $sub->purchase_amount, 2) }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $sub->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($sub->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-slate-400">No subscriptions purchased yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
