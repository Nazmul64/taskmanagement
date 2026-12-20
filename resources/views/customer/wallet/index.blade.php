@extends('customer.layouts.app')

@section('title', 'My Wallet')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-slate-900">My Wallet — Deposit, Withdraw & Ledger</h1>
        <p class="text-sm text-slate-500 mt-0.5">Add money to buy packages instantly, or withdraw your approved earnings.</p>
    </div>

    @if(!$activeSub)
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">
                    🔒 Withdrawal Locked (Free Trial Account)
                </span>
                <h2 class="font-bold text-amber-950 mt-1">Purchase a Subscription Package to Withdraw Your Earnings</h2>
                <p class="text-sm text-amber-800 mt-0.5">
                    Your free trial task rewards ({{ $user->formatMoney($availableBalance) }}) are safely stored in your wallet, but withdrawals are only unlocked once you activate a subscription package. You can deposit money below and buy a package right away!
                </p>
            </div>
            <a href="{{ route('customer.subscriptions.index') }}"
               class="px-5 py-2.5 rounded-xl bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 shrink-0 shadow-sm transition">
                Buy Package →
            </a>
        </div>
    @endif

    <!-- Wallet Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-6 text-white shadow-sm flex flex-col justify-between gap-4">
            <div>
                <div class="text-xs font-medium text-emerald-100">Available Wallet Balance ({{ $user->preferred_currency }})</div>
                <div class="text-3xl font-extrabold mt-1">{{ $user->formatMoney($availableBalance) }}</div>
                <div class="text-xs text-emerald-100 mt-2">
                    @if($user->preferred_currency === 'USDT')
                        Rate: 1 USDT = ৳{{ number_format(\App\Models\SiteSetting::current()->usdt_rate, 2) }} •
                    @endif
                    @if($canWithdraw)
                        ✓ Eligible for withdrawal
                    @elseif($activeSub)
                        Need {{ $user->formatMoney(max(0, $minWithdrawal - $availableBalance)) }} more to reach min withdrawal
                    @else
                        Deposit money to buy a package & unlock withdrawals
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-2.5 pt-1">
                <a href="{{ route('customer.wallet.deposit_page') }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl bg-white text-emerald-700 text-xs font-bold hover:bg-emerald-50 shadow-sm transition">
                    + Deposit
                </a>
                <a href="{{ route('customer.wallet.withdraw_page') }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl bg-slate-900/90 text-white text-xs font-bold hover:bg-slate-900 shadow-sm transition">
                    ↗ Withdraw
                </a>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Pending Earnings (Under Review)</div>
            <div class="text-3xl font-extrabold text-amber-600 mt-1">{{ $user->formatMoney($pendingEarnings) }}</div>
            <div class="text-xs text-slate-400 mt-2">Credited once Admin approves your submissions</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Min Withdrawal Eligibility</div>
            <div class="text-3xl font-extrabold text-slate-900 mt-1">{{ $user->formatMoney($minWithdrawal) }}</div>
            <div class="text-xs text-slate-400 mt-2">
                {{ $activeSub ? 'Based on '.$activeSub->plan->name : 'No active subscription' }}
            </div>
        </div>
    </div>

    <!-- Deposit (Add Money) + Withdrawal Request Forms -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Add Money / Deposit Form -->
        <div id="deposit-section" class="scroll-mt-24 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Deposit / Add Money to Wallet</h2>
                <p class="text-xs text-slate-500 mt-0.5">Send money to an Admin payment method below, upload screenshot + TrxID. Once Admin approves, balance is added to your wallet to buy packages.</p>
            </div>

            @if($depositMethods->isEmpty())
                <div class="p-4 rounded-xl bg-slate-50 text-xs text-slate-500">No active deposit payment methods configured by Admin yet.</div>
            @else
                <form method="POST" action="{{ route('customer.wallet.deposit') }}" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Payment Method *</label>
                        <select name="payment_method_id" id="depositMethodSelect" onchange="updateDepositMethodInfo()" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500">
                            @foreach($depositMethods as $pm)
                                <option value="{{ $pm->id }}"
                                        data-account="{{ $pm->account_number }}"
                                        data-link="{{ $pm->payment_link }}"
                                        data-image="{{ $pm->image_url }}"
                                        data-name="{{ $pm->name }}"
                                        data-currency="{{ $pm->currency ?? 'BDT' }}"
                                        data-method-type="{{ $pm->method_type ?? 'mobile_banking' }}"
                                        data-type="{{ $pm->account_type }}"
                                        data-instructions="{{ $pm->instructions }}">
                                    {{ $pm->name }} [{{ $pm->currency ?? 'BDT' }}] {{ $pm->account_number ? "({$pm->account_number})" : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div id="depositMethodInfo" class="mt-2 rounded-xl bg-indigo-50 border border-indigo-200 p-3.5 text-xs text-indigo-950 space-y-1.5 hidden"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label id="depositAmountLabel" class="block text-xs font-medium text-slate-700 mb-1">Amount (BDT) *</label>
                            <input type="number" step="0.01" min="1" name="amount" value="{{ old('amount') }}" required placeholder="e.g. 500 or 20 USDT"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label id="depositSenderLabel" class="block text-xs font-medium text-slate-700 mb-1">Your Sender Number / Binance ID *</label>
                            <input type="text" name="sender_number" value="{{ old('sender_number', $user->phone) }}" required placeholder="017XXXXXXXX / Binance ID"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Transaction ID (TrxID) *</label>
                        <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" required placeholder="e.g. 9G8H7J6K5L"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Payment Screenshot (JPG, PNG, PDF • Max 5MB)</label>
                        <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                        Submit Deposit for Admin Approval
                    </button>
                </form>
            @endif
        </div>

        <!-- Withdrawal Form with Live Commission Calculator -->
        <div id="withdraw-section" class="scroll-mt-24 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Withdraw Money</h2>
                <p class="text-xs text-slate-500 mt-0.5">Withdrawal commission is set dynamically by Admin per payment method.</p>
            </div>

            @if(!$activeSub)
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                    🔒 Withdrawals are locked until you purchase & activate a subscription package.
                </div>
            @elseif($withdrawalMethods->isEmpty())
                <div class="p-4 rounded-xl bg-slate-50 text-xs text-slate-500">No active withdrawal methods configured by Admin yet.</div>
            @else
                <form method="POST" action="{{ route('customer.wallet.withdraw') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Withdrawal Method *</label>
                        <select name="payment_method_id" id="withdrawMethodSelect" onchange="updateWithdrawCalc()" required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
                            @foreach($withdrawalMethods as $pm)
                                <option value="{{ $pm->id }}"
                                        data-currency="{{ $pm->currency ?? 'BDT' }}"
                                        data-commission="{{ (float) $pm->withdrawal_commission_percent }}">
                                    {{ $pm->name }} [{{ $pm->currency ?? 'BDT' }}] ({{ rtrim(rtrim(number_format((float) $pm->withdrawal_commission_percent, 2), '0'), '.') }}% Commission)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label id="withdrawAmountLabel" class="block text-xs font-medium text-slate-700 mb-1">Withdraw Amount *</label>
                            <input type="number" step="0.01" min="1" id="withdrawAmountInput" oninput="updateWithdrawCalc()" name="amount" required placeholder="Enter amount"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label id="withdrawAccountLabel" class="block text-xs font-medium text-slate-700 mb-1">Receiving Number / Binance ID / TRC20 *</label>
                            <input type="text" name="account_number" value="{{ old('account_number', $user->phone) }}" required placeholder="017XXXXXXXX / Binance ID / TRC20"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1">
                        <div class="flex justify-between text-slate-600">
                            <span>Withdrawal Commission (<span id="wCommPct">0</span>%):</span>
                            <span id="wCommAmt" class="font-semibold text-amber-700">-৳0.00</span>
                        </div>
                        <div class="flex justify-between text-slate-900 font-bold text-sm pt-1 border-t border-slate-200">
                            <span>You Will Receive (Net):</span>
                            <span id="wNetAmt" class="text-emerald-600">৳0.00</span>
                        </div>
                    </div>

                    <button type="submit" {{ $canWithdraw ? '' : 'disabled' }}
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-semibold shadow-sm transition">
                        {{ $canWithdraw ? 'Submit Withdrawal Request' : 'Minimum Balance Not Reached' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Recent Deposits & Withdrawals Status -->
    @if($deposits->isNotEmpty() || $withdrawals->isNotEmpty())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">My Deposit Requests</div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($deposits as $d)
                        <div class="px-5 py-3 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-slate-900">
                                    {{ $d->payment_method_name }} •
                                    @if(($d->currency ?? 'BDT') === 'USDT')
                                        ${{ number_format((float) $d->input_amount, 2) }} USDT <span class="text-slate-400 font-normal">(≈ ৳{{ number_format((float) $d->amount, 2) }})</span>
                                    @else
                                        ৳{{ number_format((float) $d->amount, 2) }}
                                    @endif
                                </div>
                                <div class="text-slate-500 font-mono">{{ $d->deposit_code }} • TrxID: {{ $d->transaction_id }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-semibold {{ $d->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($d->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                {{ ucfirst($d->status) }}
                            </span>
                        </div>
                    @empty
                        <div class="p-5 text-center text-slate-400">No deposits yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">My Withdrawal Requests</div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($withdrawals as $w)
                        <div class="px-5 py-3 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $w->payment_method_name }} ({{ $w->account_number }})</div>
                                <div class="text-slate-500">
                                    @if(($w->currency ?? 'BDT') === 'USDT')
                                        Req: ${{ number_format((float) $w->input_amount, 2) }} USDT • Fee: {{ $w->commission_percent }}% • <strong class="text-emerald-700">Net: ${{ number_format((float) $w->net_payable_amount / max(1, (float) $w->exchange_rate), 2) }} USDT</strong>
                                    @else
                                        Req: ৳{{ number_format((float) $w->requested_amount, 2) }} • Fee: {{ $w->commission_percent }}% • <strong class="text-emerald-700">Net: ৳{{ number_format((float) $w->net_payable_amount, 2) }}</strong>
                                    @endif
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-semibold {{ $w->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($w->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                {{ ucfirst($w->status) }}
                            </span>
                        </div>
                    @empty
                        <div class="p-5 text-center text-slate-400">No withdrawals yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <!-- Transaction Ledger -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-bold text-slate-900">Wallet Ledger</h2>
        </div>

        @if($transactions->isEmpty())
            <div class="p-8 text-center text-sm text-slate-500">
                No wallet transactions yet. Complete tasks or deposit money to get started!
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3">Type & Description</th>
                            <th class="px-5 py-3 text-right">Amount</th>
                            <th class="px-5 py-3 text-right">Balance After</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($transactions as $tx)
                            @php $isCredit = $tx->direction === 'credit'; @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $tx->created_at?->format('d M Y, h:i A') }}</td>
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-slate-900">{{ str_replace('_', ' ', ucfirst($tx->type)) }}</div>
                                    <div class="text-xs text-slate-500">{{ $tx->description }}</div>
                                </td>
                                <td class="px-5 py-3 text-right font-bold {{ $isCredit ? 'text-emerald-600' : 'text-rose-600' }} whitespace-nowrap">
                                    {{ $isCredit ? '+' : '-' }}৳{{ number_format((float) $tx->amount, 2) }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-800 whitespace-nowrap">
                                    ৳{{ number_format((float) $tx->balance_after, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">{{ $transactions->links() }}</div>
            @endif
        @endif
    </div>
@endsection

@push('scripts')
<script>
function updateDepositMethodInfo() {
    const sel = document.getElementById('depositMethodSelect');
    const box = document.getElementById('depositMethodInfo');
    if (!sel || !box) return;
    const opt = sel.options[sel.selectedIndex];
    const acc = opt?.dataset?.account || '';
    const link = opt?.dataset?.link || '';
    const imgUrl = opt?.dataset?.image || '';
    const pmName = opt?.dataset?.name || '';
    const curr = opt?.dataset?.currency || 'BDT';
    const type = opt?.dataset?.type || '';
    const inst = opt?.dataset?.instructions || '';

    const amtLbl = document.getElementById('depositAmountLabel');
    const sndLbl = document.getElementById('depositSenderLabel');
    if (amtLbl) amtLbl.textContent = curr === 'USDT' ? 'Amount (USDT $) *' : 'Amount (BDT ৳) *';
    if (sndLbl) sndLbl.textContent = curr === 'USDT' ? 'Your Binance ID / Sender Wallet *' : 'Your Sender Number *';

    if (!acc && !link && !inst && !imgUrl) {
        box.classList.add('hidden');
        return;
    }
    box.classList.remove('hidden');
    let html = '';
    if (imgUrl) {
        html += `<div class="flex items-center gap-3 pb-1.5 border-b border-indigo-200/70">
            <img src="${imgUrl}" alt="${pmName}" class="w-10 h-10 rounded-lg object-contain bg-white border border-indigo-200 p-0.5 shrink-0">
            <div class="font-bold text-sm text-indigo-950">${pmName}</div>
        </div>`;
    }
    if (acc) {
        html += `<div class="flex items-center justify-between gap-2 flex-wrap">
            <div><strong>${curr === 'USDT' ? 'Binance ID / TRC20 Address:' : 'Send Money To:'}</strong> <span class="font-mono font-bold select-all">${acc}</span> ${type ? `(${type})` : ''}</div>
            <button type="button" onclick="navigator.clipboard?.writeText('${acc}'); window.showToast?.('success','Copied!','Payment ID/Address copied to clipboard.',2000)" class="px-2 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-bold hover:bg-indigo-700">Copy</button>
        </div>`;
    }
    if (link) {
        html += `<div><a href="${link}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs transition">🔗 Open Binance / Payment Link ↗</a></div>`;
    }
    if (inst) {
        html += `<div class="text-indigo-800">${inst}</div>`;
    }
    box.innerHTML = html;
}

function updateWithdrawCalc() {
    const sel = document.getElementById('withdrawMethodSelect');
    const amtInput = document.getElementById('withdrawAmountInput');
    if (!sel || !amtInput) return;
    const opt = sel.options[sel.selectedIndex];
    const pct = parseFloat(opt?.dataset?.commission || 0) || 0;
    const curr = opt?.dataset?.currency || 'BDT';
    const sym = curr === 'USDT' ? '$' : '৳';
    const suffix = curr === 'USDT' ? ' USDT' : '';
    const amtLbl = document.getElementById('withdrawAmountLabel');
    const accLbl = document.getElementById('withdrawAccountLabel');
    if (amtLbl) amtLbl.textContent = curr === 'USDT' ? 'Withdraw Amount (USDT $) *' : 'Withdraw Amount (BDT ৳) *';
    if (accLbl) accLbl.textContent = curr === 'USDT' ? 'Your Binance ID / TRC20 Wallet Address *' : 'Your Receiving Account / Number *';
    const amt = parseFloat(amtInput.value || 0) || 0;
    const comm = (amt * pct) / 100;
    const net = Math.max(0, amt - comm);
    document.getElementById('wCommPct').textContent = pct;
    document.getElementById('wCommAmt').textContent = '-' + sym + comm.toFixed(2) + suffix;
    document.getElementById('wNetAmt').textContent = sym + net.toFixed(2) + suffix;
}

updateDepositMethodInfo();
updateWithdrawCalc();
</script>
@endpush
