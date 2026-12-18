@extends('admin.layouts.app')

@section('title', 'Referral Dashboard')
@section('header', 'Multi-Level Referral & Commission Dashboard')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2 text-xs font-semibold">
        <a href="{{ route('admin.referrals.dashboard') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white">Dashboard</a>
        <a href="{{ route('admin.referrals.settings') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Settings & Commission Levels</a>
        <a href="{{ route('admin.referrals.commissions') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Commissions ({{ $stats['pending_count'] }} Pending)</a>
        <a href="{{ route('admin.referrals.commissions', ['status' => 'fraud']) }}" class="px-3.5 py-2 rounded-lg bg-white border border-rose-200 text-rose-700 hover:bg-rose-50">Fraud Alerts ({{ $stats['fraud_flagged_count'] }})</a>
        <a href="{{ route('admin.referrals.users') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Referral Users & Network</a>
    </div>
    <a href="{{ route('admin.referrals.commissions.export') }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
        Export Excel/CSV Report ↓
    </a>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs text-slate-500">Total Referred Users</div>
        <div class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total_referral_users'] }}</div>
        <div class="text-xs text-slate-400 mt-0.5">{{ $stats['total_relationships'] }} tracked relationships</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs text-slate-500">Total Commission Generated</div>
        <div class="text-2xl font-bold text-indigo-700 mt-1">৳{{ number_format($stats['total_commissions_generated'], 2) }}</div>
        <div class="text-xs text-slate-400 mt-0.5">Across all active levels</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs text-slate-500">Pending Commissions</div>
        <div class="text-2xl font-bold text-amber-600 mt-1">৳{{ number_format($stats['pending_commissions'], 2) }}</div>
        <div class="text-xs text-slate-400 mt-0.5">{{ $stats['pending_count'] }} awaiting approval</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs text-slate-500">Approved / Reversed</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">৳{{ number_format($stats['approved_commissions'], 2) }}</div>
        <div class="text-xs text-rose-500 mt-0.5">Reversed: ৳{{ number_format($stats['reversed_commissions'], 2) }}</div>
    </div>
</div>

<!-- Level-Wise Performance -->
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-slate-800">Level-Wise Commission Performance</div>
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Level</th>
                <th class="px-4 py-3">Total Transactions</th>
                <th class="px-4 py-3">Total Generated</th>
                <th class="px-4 py-3">Approved & Credited</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($levelBreakdown as $row)
                <tr>
                    <td class="px-4 py-3 font-semibold text-indigo-700">Level {{ $row->level_number }}</td>
                    <td class="px-4 py-3">{{ $row->total_count }}</td>
                    <td class="px-4 py-3 font-semibold">৳{{ number_format((float) $row->total_amount, 2) }}</td>
                    <td class="px-4 py-3 font-semibold text-emerald-700">৳{{ number_format((float) $row->approved_amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No commissions generated yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Recent Commissions -->
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <span class="font-semibold text-slate-800">Recent Commission Transactions</span>
        <a href="{{ route('admin.referrals.commissions') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Manage All →</a>
    </div>
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Code</th>
                <th class="px-4 py-3">Beneficiary</th>
                <th class="px-4 py-3">Buyer / Package</th>
                <th class="px-4 py-3">Level & Rate</th>
                <th class="px-4 py-3">Commission</th>
                <th class="px-4 py-3">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($recentCommissions as $c)
                <tr>
                    <td class="px-4 py-3 font-mono text-xs">{{ $c->commission_code }}</td>
                    <td class="px-4 py-3 font-medium">{{ $c->beneficiary?->name ?? 'N/A' }}</td>
                    <td class="px-4 py-3 text-xs">{{ $c->referredUser?->name ?? 'N/A' }} • {{ $c->plan?->name ?? 'Package' }} (৳{{ number_format((float) $c->purchase_amount, 0) }})</td>
                    <td class="px-4 py-3 text-xs">L{{ $c->level_number }} ({{ $c->commission_type === 'percentage' ? $c->commission_rate.'%' : '৳'.$c->commission_rate }})</td>
                    <td class="px-4 py-3 font-bold text-emerald-700">৳{{ number_format((float) $c->commission_amount, 2) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $c->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($c->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                            {{ ucfirst($c->status) }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">No referral commissions yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
