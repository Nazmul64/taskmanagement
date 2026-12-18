@extends('customer.layouts.app')

@section('title', 'Wallet Statement')

@section('content')
    <!-- Header matching Deposit Wallet / Statement Screenshot -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Deposit Wallet & Statement</h1>
            <p class="text-sm text-slate-500 mt-0.5">View your complete wallet statement, money in/out summary, and deposit requests.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('customer.wallet.statement.export', ['from' => $from, 'to' => $to]) }}"
               class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                ↓ Download CSV
            </a>
            <button type="button" onclick="document.getElementById('depositRequestsPanel').classList.toggle('hidden')"
                    class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                📄 Deposit Requests ({{ $deposits->count() }})
            </button>
            <a href="{{ route('customer.wallet.index') }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                + Deposit
            </a>
        </div>
    </div>

    <!-- Date Range Filter -->
    <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
        <input type="date" name="from" value="{{ $from }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2">
        <span class="text-slate-400">to</span>
        <input type="date" name="to" value="{{ $to }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900">Apply</button>
    </form>

    <!-- 4 Summary Cards: Money In / Money Out / Current Balance / Net Change -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs text-slate-500">Money In</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1.5">৳{{ number_format($moneyIn, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs text-slate-500">Money Out</div>
            <div class="text-2xl font-extrabold text-rose-600 mt-1.5">৳{{ number_format($moneyOut, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs text-slate-500">Current Balance</div>
            <div class="text-2xl font-extrabold text-blue-600 mt-1.5">৳{{ number_format($currentBalance, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs text-slate-500">Net Change</div>
            <div class="text-2xl font-extrabold {{ $netChange >= 0 ? 'text-emerald-600' : 'text-rose-600' }} mt-1.5">
                {{ $netChange >= 0 ? '+' : '' }}৳{{ number_format($netChange, 2) }}
            </div>
        </div>
    </div>

    <!-- Toggleable Deposit Requests Drawer -->
    <div id="depositRequestsPanel" class="hidden bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">My Deposit Requests</div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($deposits as $d)
                <div class="px-5 py-3 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $d->payment_method_name }} • ৳{{ number_format((float) $d->amount, 2) }}</div>
                        <div class="text-slate-500 font-mono">{{ $d->deposit_code }} • TrxID: {{ $d->transaction_id }} • {{ $d->created_at->format('d M Y, h:i A') }}</div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full font-bold {{ $d->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($d->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                        {{ ucfirst($d->status) }}
                    </span>
                </div>
            @empty
                <div class="p-6 text-center text-slate-400">No deposit requests yet.</div>
            @endforelse
        </div>
    </div>

    <!-- Statement Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3">Date & Time</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Description</th>
                    <th class="px-5 py-3 text-right">Amount</th>
                    <th class="px-5 py-3 text-right">Balance After</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $tx)
                    @php $isCredit = $tx->direction === 'credit'; @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $tx->created_at?->format('d M Y, h:i A') }}</td>
                        <td class="px-5 py-3 text-xs font-semibold uppercase text-slate-700">{{ str_replace('_', ' ', $tx->type) }}</td>
                        <td class="px-5 py-3 text-xs text-slate-600">{{ $tx->description }}</td>
                        <td class="px-5 py-3 text-right font-bold {{ $isCredit ? 'text-emerald-600' : 'text-rose-600' }} whitespace-nowrap">
                            {{ $isCredit ? '+' : '-' }}৳{{ number_format((float) $tx->amount, 2) }}
                        </td>
                        <td class="px-5 py-3 text-right font-semibold text-slate-900 whitespace-nowrap">
                            ৳{{ number_format((float) $tx->balance_after, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400">No transactions found for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($transactions->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $transactions->links() }}</div>
        @endif
    </div>
@endsection
