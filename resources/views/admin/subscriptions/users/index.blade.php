@extends('admin.layouts.app')

@section('title', 'Subscription Management')
@section('header', 'User Subscriptions & Expiration Management')

@section('content')
<!-- Direct Admin Grant Panel (Free Access for Friends/Team) -->
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <h3 class="font-semibold text-slate-800 mb-3">Grant Subscription Directly to User (No Payment Required)</h3>
    <form method="POST" action="{{ route('admin.subscriptions.grant') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Select User</label>
            <select name="user_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->phone ?? $u->email }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Subscription Package</label>
            <select name="subscription_plan_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($plans as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->duration_label }}, {{ $p->daily_task_limit }}/day)</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Notes (Optional)</label>
            <input type="text" name="notes" placeholder="e.g. Friend / Tester Access" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            Grant Active Access
        </button>
    </form>
</div>

<!-- Tabs -->
<div class="flex flex-wrap gap-2">
    @foreach (['all' => 'All Subscriptions', 'active' => 'Active', 'expired' => 'Expired', 'suspended' => 'Suspended', 'pending' => 'Pending', 'renewals' => 'Renewal History'] as $key => $label)
        <a href="{{ route('admin.subscriptions.index', ['tab' => $key]) }}"
            class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === $key ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

@if ($tab === 'renewals' && $renewalHistory)
    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Package</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">New Expiration</th>
                    <th class="px-4 py-3">Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($renewalHistory as $h)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $h->created_at->format('d M Y H:i') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $h->user->name ?? 'N/A' }}</td>
                        <td class="px-4 py-3">{{ $h->plan->name ?? 'N/A' }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-xs font-medium">{{ $h->action }}</span></td>
                        <td class="px-4 py-3 text-xs">{{ $h->new_expiration_date?->format('d M Y H:i') ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $h->notes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No history records found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $renewalHistory->links() }}</div>
    </div>
@else
    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Sub ID</th>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Package</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Activation / Expiry</th>
                    <th class="px-4 py-3">Remaining</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($subscriptions as $sub)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $sub->subscription_code }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $sub->user->name ?? 'N/A' }}</div>
                            <div class="text-xs text-slate-500">ID #{{ $sub->user_id }} • {{ $sub->user->phone ?? $sub->user->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $sub->plan->name ?? 'N/A' }}</div>
                            @if ($sub->is_free_grant)
                                <span class="text-[11px] text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded">Admin Grant</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">৳{{ number_format($sub->purchase_amount, 2) }}</td>
                        <td class="px-4 py-3 text-xs">
                            <div>Start: {{ $sub->activation_date?->format('d M Y') ?? '-' }}</div>
                            <div>End: {{ $sub->expiration_date?->format('d M Y') ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 font-semibold">{{ $sub->remaining_days }} days</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100">{{ ucfirst($sub->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right space-y-1">
                            @php $pendingPayment = $sub->payments->firstWhere('status', 'pending'); @endphp
                            @if ($pendingPayment)
                                <form method="POST" action="{{ route('admin.subscriptions.payments.verify', $pendingPayment) }}" class="inline">
                                    @csrf
                                    <button class="bg-emerald-600 text-white px-2 py-1 rounded text-xs">Verify Pay</button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('admin.subscriptions.extend', $sub) }}" class="inline-flex items-center gap-1">
                                @csrf
                                <input type="number" name="duration_value" value="30" min="1" class="w-14 border rounded px-1.5 py-0.5 text-xs">
                                <select name="duration_unit" class="border rounded px-1 py-0.5 text-xs">
                                    <option value="days">d</option>
                                    <option value="months">m</option>
                                </select>
                                <button class="bg-indigo-600 text-white px-2 py-0.5 rounded text-xs">Extend</button>
                            </form>

                            @if ($sub->status === 'active')
                                <form method="POST" action="{{ route('admin.subscriptions.suspend', $sub) }}" class="inline">
                                    @csrf
                                    <button class="text-rose-600 text-xs hover:underline ml-1">Suspend</button>
                                </form>
                            @elseif ($sub->status === 'suspended')
                                <form method="POST" action="{{ route('admin.subscriptions.resume', $sub) }}" class="inline">
                                    @csrf
                                    <button class="text-emerald-600 text-xs hover:underline ml-1">Resume</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">No subscriptions found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $subscriptions->links() }}</div>
    </div>
@endif
@endsection
