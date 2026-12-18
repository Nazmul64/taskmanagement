@extends('admin.layouts.app')

@section('title', 'Wallet, Deposits & Withdrawals')
@section('header', 'Wallet Deposits, Withdrawals & Ledger')

@section('content')
<!-- Pending & Recent Wallet Deposits (Add Money -> Approves into Customer Wallet) -->
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="font-semibold text-slate-900">Wallet Deposit Requests (Add Money)</h3>
            <p class="text-xs text-slate-500">Approving a deposit credits the customer's wallet so they can buy packages instantly.</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold">
            {{ $deposits->where('status', 'pending')->count() }} Pending
        </span>
    </div>
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Code / User</th>
                <th class="px-4 py-3">Method & TrxID</th>
                <th class="px-4 py-3">Amount</th>
                <th class="px-4 py-3">Proof</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($deposits as $dep)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $dep->user->name ?? 'N/A' }}</div>
                        <div class="text-xs text-slate-500 font-mono">{{ $dep->deposit_code }} • {{ $dep->created_at->format('d M H:i') }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs">
                        <div class="font-semibold text-slate-800">{{ $dep->payment_method_name }}</div>
                        <div class="text-slate-600">From: {{ $dep->sender_number }}</div>
                        <div class="font-mono text-indigo-700">TrxID: {{ $dep->transaction_id }}</div>
                    </td>
                    <td class="px-4 py-3 font-bold text-emerald-700">৳{{ number_format((float) $dep->amount, 2) }}</td>
                    <td class="px-4 py-3 text-xs">
                        @if($dep->proof_url)
                            <a href="{{ $dep->proof_url }}" target="_blank" class="text-indigo-600 font-semibold hover:underline">View Screenshot ↗</a>
                        @else
                            <span class="text-slate-400">No file</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $dep->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($dep->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                            {{ ucfirst($dep->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @if($dep->status === 'pending')
                            <form method="POST" action="{{ route('admin.wallet.deposits.approve', $dep) }}" class="inline">
                                @csrf
                                <button class="px-3 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Approve & Credit</button>
                            </form>
                            <form method="POST" action="{{ route('admin.wallet.deposits.reject', $dep) }}" class="inline-flex items-center gap-1 ml-1">
                                @csrf
                                <input type="text" name="reason" required placeholder="Reject reason" class="w-28 rounded border border-slate-300 px-2 py-1 text-xs">
                                <button class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Reject</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">{{ $dep->reviewed_at?->format('d M H:i') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">No deposit requests yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Pending & Recent Withdrawals (With Commission Calculation) -->
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="font-semibold text-slate-900">Withdrawal Requests (Commission Applied)</h3>
            <p class="text-xs text-slate-500">Commission is calculated automatically from the Payment Method settings. Rejecting refunds the full amount.</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold">
            {{ $withdrawals->where('status', 'pending')->count() }} Pending
        </span>
    </div>
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Code / User</th>
                <th class="px-4 py-3">Method & Account</th>
                <th class="px-4 py-3">Requested</th>
                <th class="px-4 py-3">Commission</th>
                <th class="px-4 py-3">Net Payable</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($withdrawals as $w)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $w->user->name ?? 'N/A' }}</div>
                        <div class="text-xs text-slate-500 font-mono">{{ $w->withdrawal_code }} • {{ $w->created_at->format('d M H:i') }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs">
                        <div class="font-semibold text-slate-800">{{ $w->payment_method_name }}</div>
                        <div class="font-mono text-indigo-700">{{ $w->account_number }}</div>
                    </td>
                    <td class="px-4 py-3 font-medium">৳{{ number_format((float) $w->requested_amount, 2) }}</td>
                    <td class="px-4 py-3 text-xs text-amber-700">
                        {{ rtrim(rtrim(number_format((float) $w->commission_percent, 2), '0'), '.') }}% (-৳{{ number_format((float) $w->commission_amount, 2) }})
                    </td>
                    <td class="px-4 py-3 font-bold text-emerald-700">৳{{ number_format((float) $w->net_payable_amount, 2) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $w->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($w->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                            {{ ucfirst($w->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @if($w->status === 'pending')
                            <form method="POST" action="{{ route('admin.wallet.withdrawals.approve', $w) }}" class="inline">
                                @csrf
                                <button class="px-3 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Mark Paid</button>
                            </form>
                            <form method="POST" action="{{ route('admin.wallet.withdrawals.reject', $w) }}" class="inline-flex items-center gap-1 ml-1">
                                @csrf
                                <input type="text" name="reason" required placeholder="Reject reason" class="w-28 rounded border border-slate-300 px-2 py-1 text-xs">
                                <button class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Reject & Refund</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">{{ $w->reviewed_at?->format('d M H:i') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">No withdrawal requests yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Manual Wallet Adjustment -->
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <h3 class="font-semibold text-slate-800 mb-3">Manual Wallet Adjustment</h3>
    <form method="POST" action="{{ route('admin.wallet.adjust') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">User</label>
            <select name="user_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }} (৳{{ number_format((float) $u->wallet_balance, 2) }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Direction</label>
            <select name="direction" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="credit">Credit (+)</option>
                <option value="debit">Debit (-)</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Amount (BDT)</label>
            <input type="number" step="0.01" min="0.01" name="amount" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Description</label>
            <input type="text" name="description" required placeholder="Reason for adjustment" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg">Record Entry</button>
    </form>
</div>

<!-- Full Wallet Ledger -->
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Date</th>
                <th class="px-4 py-3">User</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3">Amount</th>
                <th class="px-4 py-3">Balance Before → After</th>
                <th class="px-4 py-3">Description</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($transactions as $tx)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $tx->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium">{{ $tx->user->name ?? 'N/A' }}</td>
                    <td class="px-4 py-3 text-xs uppercase">{{ $tx->type }}</td>
                    <td class="px-4 py-3 font-semibold {{ $tx->direction === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $tx->direction === 'credit' ? '+' : '-' }}৳{{ number_format((float) $tx->amount, 2) }}
                    </td>
                    <td class="px-4 py-3 text-xs">৳{{ number_format((float) $tx->balance_before, 2) }} → <strong>৳{{ number_format((float) $tx->balance_after, 2) }}</strong></td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $tx->description }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No wallet transactions recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $transactions->links() }}</div>
</div>
@endsection
