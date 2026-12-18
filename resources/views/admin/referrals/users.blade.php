@extends('admin.layouts.app')

@section('title', 'Referral Users & Fraud Control')
@section('header', 'Referral Users, Codes & Fraud Control')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2 text-xs font-semibold">
        <a href="{{ route('admin.referrals.dashboard') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Dashboard</a>
        <a href="{{ route('admin.referrals.settings') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Settings & Levels</a>
        <a href="{{ route('admin.referrals.commissions') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Commissions</a>
        <a href="{{ route('admin.referrals.users') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white">Referral Users</a>
    </div>
    <form method="GET" class="flex gap-2">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search name, email, REF code..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        <button class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold">Search</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">User</th>
                <th class="px-4 py-3">Referral Code</th>
                <th class="px-4 py-3">Referred By</th>
                <th class="px-4 py-3">Direct Referrals</th>
                <th class="px-4 py-3">Referral Earnings</th>
                <th class="px-4 py-3">Referral Status</th>
                <th class="px-4 py-3 text-right">Fraud Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($users as $u)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                        <div class="text-xs text-slate-500">{{ $u->email }} • {{ $u->phone }}</div>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs font-bold text-indigo-700">
                        {{ $u->referral_code ?? 'Pending' }}
                        @if($u->referralCodeRecord)
                            <div class="text-[11px] font-normal text-slate-400">{{ $u->referralCodeRecord->total_clicks }} clicks</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if($u->referrer)
                            <div class="font-medium text-slate-800">{{ $u->referrer->name }}</div>
                            <div class="text-slate-400 font-mono">{{ $u->referrer->referral_code }}</div>
                        @else
                            <span class="text-slate-400">Organic</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 font-bold">{{ $u->direct_referrals_count }}</td>
                    <td class="px-4 py-3 font-bold text-emerald-700">৳{{ number_format((float) $u->referral_balance, 2) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $u->referral_suspended ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                            {{ $u->referral_suspended ? 'Suspended' : 'Active' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('admin.referrals.users.toggle_suspend', $u) }}">
                            @csrf
                            <button class="px-3 py-1 rounded text-xs font-semibold {{ $u->referral_suspended ? 'bg-emerald-600 text-white' : 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100' }}">
                                {{ $u->referral_suspended ? 'Unsuspend' : 'Suspend Referral' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No users found.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $users->links() }}</div>
</div>
@endsection
