@extends('admin.layouts.app')

@section('title', 'Users Management')
@section('header', 'Total Users Management')

@section('content')
<!-- Summary Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <a href="{{ route('admin.users.index') }}" class="bg-white rounded-xl p-4 border border-slate-200 hover:border-indigo-300 transition">
        <p class="text-[11px] font-medium text-slate-500 uppercase">Total Users</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($summary['total']) }}</p>
    </a>
    <a href="{{ route('admin.users.index', ['status' => 'active']) }}" class="bg-white rounded-xl p-4 border border-slate-200 hover:border-emerald-300 transition">
        <p class="text-[11px] font-medium text-slate-500 uppercase">Active Users</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($summary['active']) }}</p>
    </a>
    <a href="{{ route('admin.users.index', ['status' => 'blocked']) }}" class="bg-white rounded-xl p-4 border border-slate-200 hover:border-rose-300 transition">
        <p class="text-[11px] font-medium text-slate-500 uppercase">Blocked Users</p>
        <p class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($summary['blocked']) }}</p>
    </a>
    <div class="bg-white rounded-xl p-4 border border-slate-200">
        <p class="text-[11px] font-medium text-slate-500 uppercase">Total Wallet Balance</p>
        <p class="text-2xl font-bold text-indigo-600 mt-1">৳{{ number_format($summary['total_balance'], 2) }}</p>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="bg-white rounded-xl border border-slate-200 p-4">
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search name, email, phone, or referral code..."
               class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="all" @selected($status === 'all')>All Status</option>
            <option value="active" @selected($status === 'active')>Active Only</option>
            <option value="blocked" @selected($status === 'blocked')>Blocked Only</option>
        </select>
        <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Search</button>
        @if($search !== '' || $status !== 'all')
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-600 text-center hover:bg-slate-50">Reset</a>
        @endif
    </form>
</div>

<!-- Users Table -->
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Contact</th>
                    <th class="px-4 py-3">Country / Currency</th>
                    <th class="px-4 py-3">Wallet Balance</th>
                    <th class="px-4 py-3">Active Plans</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $u)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <a href="{{ route('admin.users.show', $u) }}" class="flex items-center gap-2.5 group">
                                @if($u->avatar_url)
                                    <img src="{{ $u->avatar_url }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($u->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div>
                                    <div class="font-semibold text-slate-900 group-hover:text-indigo-600 flex items-center gap-1">
                                        <span>{{ $u->name }}</span>
                                        @if($u->kyc_verified)
                                            @include('partials.verified-badge')
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-400 font-mono">#{{ $u->id }} • {{ $u->referral_code ?? '—' }}</div>
                                </div>
                            </a>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="text-slate-800">{{ $u->email }}</div>
                            <div class="text-slate-500 font-mono">{{ $u->phone }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                            <div class="text-slate-800">{{ $u->country ?? 'Bangladesh' }}</div>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold text-[10px]">{{ $u->preferred_currency }}</span>
                        </td>
                        <td class="px-4 py-3 font-bold text-emerald-700 whitespace-nowrap">
                            ৳{{ number_format((float) $u->wallet_balance, 2) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-xs">
                            <span class="px-2 py-0.5 rounded-full {{ $u->active_subscriptions_count > 0 ? 'bg-indigo-50 text-indigo-700 font-bold' : 'bg-slate-100 text-slate-500' }}">
                                {{ $u->active_subscriptions_count }} active
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if($u->is_active)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Active</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Blocked</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5 text-xs">
                            <a href="{{ route('admin.users.show', $u) }}" class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold">Manage / Balance</a>
                            <form method="POST" action="{{ route('admin.users.toggle_block', $u) }}" class="inline"
                                  onsubmit="return confirm('{{ $u->is_active ? 'Block this user? They will be logged out immediately from Web & App.' : 'Unblock this user so they can log in again?' }}')">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded font-semibold {{ $u->is_active ? 'bg-rose-50 text-rose-600 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                    {{ $u->is_active ? 'Block' : 'Unblock' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">
        {{ $users->links() }}
    </div>
</div>
@endsection
