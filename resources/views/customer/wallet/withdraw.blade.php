@extends('customer.layouts.app')

@section('title', 'Withdraw Funds')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Withdraw Funds</h1>
                <p class="text-sm text-slate-500 mt-0.5">Choose your payout method, enter your receiving number or Binance ID, and submit.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('customer.wallet.deposit_page') }}" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition">
                    + Deposit
                </a>
                <a href="{{ route('customer.wallet.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                    Wallet Ledger
                </a>
            </div>
        </div>

        <div class="bg-slate-900 text-white rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div>
                <div class="text-xs text-slate-300 uppercase tracking-wider font-semibold">Available Balance ({{ $user->preferred_currency }})</div>
                <div class="text-3xl font-bold mt-1">{{ $user->formatMoney($availableBalance) }}</div>
                <div class="text-xs text-slate-300 mt-1">
                    Min Withdrawal: <strong>{{ $user->formatMoney($minWithdrawal) }}</strong>
                    @if($activeSub) • Plan: {{ $activeSub->plan->name }} @endif
                </div>
            </div>
            @if(!$activeSub)
                <a href="{{ route('customer.subscriptions.index') }}" class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shrink-0 transition">
                    Buy Package to Unlock Withdraw
                </a>
            @endif
        </div>

        @if(!$activeSub)
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 text-sm text-amber-900">
                Withdrawals are locked on Free Trial accounts. Purchase any subscription package to withdraw your earnings.
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            @if($withdrawalMethods->isEmpty())
                <div class="p-6 text-center text-sm text-slate-500">No active withdrawal methods are configured by Admin yet.</div>
            @else
                <form method="POST" action="{{ route('customer.wallet.withdraw') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="withdrawMethodSelect" class="block text-sm font-semibold text-slate-800 mb-2">1. Choose Withdrawal Method</label>
                        <select id="withdrawMethodSelect" name="payment_method_id" onchange="selectWithdrawDropdown(this)" required
                                class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-200 focus:outline-none">
                            @foreach($withdrawalMethods as $idx => $pm)
                                <option value="{{ $pm->id }}" @selected($idx === 0)
                                        data-currency="{{ $pm->currency ?? 'BDT' }}"
                                        data-commission="{{ (float) $pm->withdrawal_commission_percent }}"
                                        data-name="{{ $pm->name }}"
                                        data-image="{{ $pm->image_url }}"
                                        data-min="{{ $pm->min_withdrawal_amount !== null ? (float) $pm->min_withdrawal_amount : '' }}"
                                        data-max="{{ $pm->max_withdrawal_amount !== null ? (float) $pm->max_withdrawal_amount : '' }}">
                                    {{ $pm->name }} ({{ $pm->currency ?? 'BDT' }} • {{ rtrim(rtrim(number_format((float) $pm->withdrawal_commission_percent, 2), '0'), '.') }}% Fee)
                                </option>
                            @endforeach
                        </select>
                        <div id="withdrawMethodInfo" class="mt-3 rounded-xl bg-slate-50 border border-slate-200 p-3.5 flex items-center gap-3"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label id="wAmtLabel" class="block text-xs font-semibold text-slate-700 mb-1">Withdraw Amount *</label>
                            <input type="number" step="0.01" min="1" id="wAmtInput" name="amount" oninput="recalcWithdraw()" required placeholder="Enter amount"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-200 focus:outline-none">
                        </div>
                        <div>
                            <label id="wAccLabel" class="block text-xs font-semibold text-slate-700 mb-1">Receiving Phone Number / Binance ID / TRC20 *</label>
                            <input type="text" name="account_number" value="{{ old('account_number', $user->phone) }}" required placeholder="017XXXXXXXX / Binance ID / TRC20 Address"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-200 focus:outline-none">
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm space-y-1.5">
                        <div class="flex justify-between text-slate-600 text-xs">
                            <span>Commission (<span id="wFeePct">0</span>%):</span>
                            <span id="wFeeAmt" class="font-semibold text-amber-700">-0.00</span>
                        </div>
                        <div class="flex justify-between font-bold text-slate-900 pt-2 border-t border-slate-200">
                            <span>Net Amount You Receive:</span>
                            <span id="wNetTotal" class="text-emerald-600">0.00</span>
                        </div>
                    </div>

                    <button type="submit" {{ $canWithdraw ? '' : 'disabled' }}
                            class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-bold shadow-sm transition">
                        {{ $canWithdraw ? 'Submit Withdrawal Request' : (!$activeSub ? 'Activate a Package First' : 'Minimum Balance Not Reached') }}
                    </button>
                </form>
            @endif
        </div>

        @if($withdrawals->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">Recent Withdrawal Requests</div>
                <div class="divide-y divide-slate-100 text-xs">
                    @foreach($withdrawals as $w)
                        <div class="px-5 py-3 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $w->payment_method_name }} — <span class="font-mono">{{ $w->account_number }}</span></div>
                                <div class="text-slate-500">
                                    @if(($w->currency ?? 'BDT') === 'USDT')
                                        Req: ${{ number_format((float) $w->input_amount, 2) }} USDT • Fee: {{ $w->commission_percent }}%
                                    @else
                                        Req: ৳{{ number_format((float) $w->requested_amount, 2) }} • Fee: {{ $w->commission_percent }}% • Net: ৳{{ number_format((float) $w->net_payable_amount, 2) }}
                                    @endif
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full font-semibold {{ $w->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($w->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                {{ ucfirst($w->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
let currentWithdrawMeta = { currency: 'BDT', pct: 0 };

function selectWithdrawDropdown(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt) return;
    currentWithdrawMeta.currency = opt.dataset.currency || 'BDT';
    currentWithdrawMeta.pct = parseFloat(opt.dataset.commission || 0) || 0;
    const name = opt.dataset.name || '';
    const img = opt.dataset.image || '';
    const minW = opt.dataset.min || '';
    const maxW = opt.dataset.max || '';

    const logoHtml = img
        ? `<img src="${img}" alt="${name}" class="w-11 h-11 rounded-lg object-contain border border-slate-200 bg-white p-1 shrink-0">`
        : `<div class="w-11 h-11 rounded-lg bg-slate-200 text-slate-800 font-bold text-xs flex items-center justify-center shrink-0">${name.slice(0,2).toUpperCase()}</div>`;
    const limits = [];
    if (minW) limits.push(`Min: ৳${parseFloat(minW).toFixed(0)}`);
    if (maxW) limits.push(`Max: ৳${parseFloat(maxW).toFixed(0)}`);

    document.getElementById('withdrawMethodInfo').innerHTML = `${logoHtml}<div class="min-w-0">
        <div class="font-bold text-sm text-slate-900">${name}</div>
        <div class="text-[11px] text-slate-500">${currentWithdrawMeta.currency} • Fee: ${currentWithdrawMeta.pct}%${limits.length ? ' • ' + limits.join(' / ') : ''}</div>
    </div>`;

    document.getElementById('wAmtLabel').textContent = currentWithdrawMeta.currency === 'USDT' ? 'Withdraw Amount (USDT $) *' : 'Withdraw Amount (BDT ৳) *';
    document.getElementById('wAccLabel').textContent = currentWithdrawMeta.currency === 'USDT' ? 'Your Binance ID / TRC20 Wallet Address *' : 'Your Receiving Phone Number / Account *';
    recalcWithdraw();
}

function recalcWithdraw() {
    const amt = parseFloat(document.getElementById('wAmtInput')?.value || 0) || 0;
    const fee = (amt * currentWithdrawMeta.pct) / 100;
    const net = Math.max(0, amt - fee);
    const sym = currentWithdrawMeta.currency === 'USDT' ? '$' : '৳';
    const suf = currentWithdrawMeta.currency === 'USDT' ? ' USDT' : '';
    document.getElementById('wFeePct').textContent = currentWithdrawMeta.pct;
    document.getElementById('wFeeAmt').textContent = '-' + sym + fee.toFixed(2) + suf;
    document.getElementById('wNetTotal').textContent = sym + net.toFixed(2) + suf;
}

const wSel = document.getElementById('withdrawMethodSelect');
if (wSel) selectWithdrawDropdown(wSel);
</script>
@endpush
