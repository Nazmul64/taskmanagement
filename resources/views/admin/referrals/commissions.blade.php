@extends('admin.layouts.app')

@section('title', 'Referral Commissions')
@section('header', 'Referral Commission Transactions & Fraud Review')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2 text-xs font-semibold">
        <a href="{{ route('admin.referrals.dashboard') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Dashboard</a>
        <a href="{{ route('admin.referrals.settings') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Settings & Levels</a>
        <a href="{{ route('admin.referrals.commissions') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white">Commissions</a>
        <a href="{{ route('admin.referrals.users') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Referral Users</a>
    </div>
    <a href="{{ route('admin.referrals.commissions.export', ['status' => $status]) }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
        Export Excel/CSV ↓
    </a>
</div>

<!-- Filters -->
<form method="GET" class="bg-white rounded-xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-6 gap-3 items-end text-xs">
    <div>
        <label class="block font-medium text-slate-600 mb-1">Status</label>
        <select name="status" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
            @foreach(['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'reversed' => 'Reversed', 'fraud' => 'Flagged Fraud'] as $k => $lbl)
                <option value="{{ $k }}" @selected($status === $k)>{{ $lbl }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block font-medium text-slate-600 mb-1">Level</label>
        <input type="number" min="1" max="20" name="level" value="{{ $level }}" placeholder="Any" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
    </div>
    <div>
        <label class="block font-medium text-slate-600 mb-1">From Date</label>
        <input type="date" name="from" value="{{ $from }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
    </div>
    <div>
        <label class="block font-medium text-slate-600 mb-1">To Date</label>
        <input type="date" name="to" value="{{ $to }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
    </div>
    <div>
        <label class="block font-medium text-slate-600 mb-1">Search</label>
        <input type="text" name="search" value="{{ $search }}" placeholder="Code / User..." class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
    </div>
    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-semibold">Filter</button>
</form>

<!-- Table -->
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Code / Date</th>
                <th class="px-4 py-3">Beneficiary</th>
                <th class="px-4 py-3">Buyer / Package</th>
                <th class="px-4 py-3">Level & Snapshot</th>
                <th class="px-4 py-3">Commission</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($commissions as $c)
                <tr class="{{ $c->is_flagged_fraud ? 'bg-rose-50/40' : '' }}">
                    <td class="px-4 py-3 text-xs">
                        <div class="font-mono font-semibold text-slate-800">{{ $c->commission_code }}</div>
                        <div class="text-slate-400">{{ $c->created_at->format('d M Y H:i') }}</div>
                        @if($c->is_flagged_fraud)
                            <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">⚠ {{ $c->fraud_reason }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $c->beneficiary?->name ?? 'N/A' }}</div>
                        <div class="text-xs text-slate-500">{{ $c->beneficiary?->email }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs">
                        <div class="font-medium text-slate-800">{{ $c->referredUser?->name ?? 'N/A' }}</div>
                        <div class="text-slate-500">{{ $c->plan?->name ?? 'Package' }} • ৳{{ number_format((float) $c->purchase_amount, 2) }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs">
                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold">Level {{ $c->level_number }}</span>
                        <div class="text-slate-500 mt-0.5">{{ $c->commission_type === 'percentage' ? $c->commission_rate.'%' : 'Fixed ৳'.$c->commission_rate }}</div>
                    </td>
                    <td class="px-4 py-3 font-bold text-emerald-700 whitespace-nowrap">৳{{ number_format((float) $c->commission_amount, 2) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $c->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($c->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                            {{ ucfirst($c->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @if($c->status === 'pending')
                            <form method="POST" action="{{ route('admin.referrals.commissions.approve', $c) }}" class="inline">
                                @csrf
                                <button class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('admin.referrals.commissions.reject', $c) }}" class="inline-flex items-center gap-1 ml-1">
                                @csrf
                                <input type="text" name="reason" required placeholder="Reason" class="w-24 rounded border border-slate-300 px-2 py-1 text-xs">
                                <button class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Reject</button>
                            </form>
                        @elseif($c->status === 'approved')
                            <form method="POST" action="{{ route('admin.referrals.commissions.reverse', $c) }}" class="inline-flex items-center gap-1" onsubmit="return confirm('Reverse this approved commission and deduct from wallet?')">
                                @csrf
                                <input type="text" name="reason" required placeholder="Refund / Reversal reason" class="w-32 rounded border border-slate-300 px-2 py-1 text-xs">
                                <button class="px-2.5 py-1 rounded bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">Reverse</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">{{ $c->rejection_reason ?: '—' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No commissions found.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $commissions->links() }}</div>
</div>
@endsection
