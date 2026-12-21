@extends('customer.layouts.app')

@section('title', 'Deposit Funds')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Deposit Funds</h1>
                <p class="text-sm text-slate-500 mt-0.5">Add funds to your wallet to activate subscription packages.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('customer.wallet.withdraw_page') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                    Go to Withdraw
                </a>
                <a href="{{ route('customer.wallet.index') }}" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                    Wallet Ledger
                </a>
            </div>
        </div>

        <div class="bg-emerald-950 text-white rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div>
                <div class="text-xs text-emerald-200 uppercase tracking-wider font-semibold">Current Balance ({{ $user->preferred_currency }})</div>
                <div class="text-3xl font-bold mt-1">{{ $user->formatMoney($availableBalance) }}</div>
            </div>
            @if($user->preferred_currency !== 'BDT')
                <div class="text-xs text-emerald-100 bg-white/10 px-3.5 py-2 rounded-lg">
                    1 USDT = ৳{{ number_format(\App\Models\SiteSetting::current()->usdt_rate, 2) }}
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            @if($depositMethods->isEmpty())
                <div class="p-6 text-center text-sm text-slate-500">No active deposit methods are configured by Admin yet.</div>
            @else
                <form method="POST" action="{{ route('customer.wallet.deposit') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <div>
                        <label for="depositMethodSelect" class="block text-sm font-semibold text-slate-800 mb-2">1. Select Deposit Method</label>
                        <select id="depositMethodSelect" name="payment_method_id" onchange="selectDepositDropdown(this)" required
                                class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none">
                            @foreach($depositMethods as $idx => $pm)
                                <option value="{{ $pm->id }}" @selected($idx === 0)
                                        data-account="{{ $pm->account_number }}"
                                        data-link="{{ $pm->payment_link }}"
                                        data-image="{{ $pm->image_url }}"
                                        data-name="{{ $pm->name }}"
                                        data-currency="{{ $pm->currency ?? 'BDT' }}"
                                        data-type="{{ $pm->account_type }}"
                                        data-instructions="{{ $pm->instructions }}">
                                    {{ $pm->name }} ({{ $pm->currency ?? 'BDT' }}{{ $pm->account_type ? ' • '.$pm->account_type : '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="depositDetailsBox" class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm space-y-2"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label id="depAmtLabel" class="block text-xs font-semibold text-slate-700 mb-1">Amount *</label>
                            <input type="number" step="0.01" min="1" name="amount" value="{{ old('amount') }}" required placeholder="Enter amount"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none">
                        </div>
                        <div>
                            <label id="depSenderLabel" class="block text-xs font-semibold text-slate-700 mb-1">Your Sender Number / Binance ID *</label>
                            <input type="text" name="sender_number" value="{{ old('sender_number', $user->phone) }}" required placeholder="017XXXXXXXX or Binance ID"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Transaction ID / TxID *</label>
                            <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" required placeholder="e.g. 9G8H7J6K5L"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Screenshot / Proof (Optional)</label>
                            <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                        Submit Deposit Request
                    </button>
                </form>
            @endif
        </div>

        @if($deposits->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">Recent Deposit Requests</div>
                <div class="divide-y divide-slate-100 text-xs">
                    @foreach($deposits as $d)
                        <div class="px-5 py-3 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-slate-900">
                                    {{ $d->payment_method_name }} •
                                    @if(($d->currency ?? 'BDT') === 'USDT')
                                        ${{ number_format((float) $d->input_amount, 2) }} USDT
                                    @else
                                        ৳{{ number_format((float) $d->amount, 2) }}
                                    @endif
                                </div>
                                <div class="text-slate-500 font-mono">{{ $d->deposit_code }} • TrxID: {{ $d->transaction_id }}</div>
                                @if($d->proof_url)
                                    <a href="{{ $d->proof_url }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-indigo-600 font-semibold hover:underline">
                                        🖼 View Screenshot Proof ↗
                                    </a>
                                @endif
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full font-semibold {{ $d->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($d->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                {{ ucfirst($d->status) }}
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
function selectDepositDropdown(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt) return;
    const acc = opt.dataset.account || '';
    const link = opt.dataset.link || '';
    const img = opt.dataset.image || '';
    const name = opt.dataset.name || '';
    const curr = opt.dataset.currency || 'BDT';
    const type = opt.dataset.type || '';
    const inst = opt.dataset.instructions || '';

    document.getElementById('depAmtLabel').textContent = curr === 'USDT' ? 'Amount (USDT $) *' : 'Amount (BDT ৳) *';
    document.getElementById('depSenderLabel').textContent = curr === 'USDT' ? 'Your Binance ID / Sender Wallet *' : 'Your Sender Number *';

    let html = `<div class="flex items-center gap-3 pb-2 border-b border-slate-200">`;
    if (img) {
        html += `<img src="${img}" alt="${name}" class="w-11 h-11 rounded-lg object-contain border border-slate-200 bg-white p-1 shrink-0">`;
    } else {
        html += `<div class="w-11 h-11 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center shrink-0">${name.slice(0,2).toUpperCase()}</div>`;
    }
    html += `<div><div class="font-bold text-slate-900 text-sm">${name}</div><div class="text-[11px] text-slate-500">${curr}${type ? ' • ' + type : ''}</div></div></div>`;

    if (acc) {
        html += `<div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <div><span class="text-slate-500 text-xs">${curr === 'USDT' ? 'Binance ID / TRC20 Address:' : 'Send Money To:'}</span> <strong class="font-mono text-slate-900 select-all ml-1">${acc}</strong> ${type ? `<span class="text-xs text-slate-500">(${type})</span>` : ''}</div>
            <button type="button" onclick="navigator.clipboard?.writeText('${acc}'); window.showToast?.('success','Copied','Account ID copied to clipboard.',2000)" class="px-3 py-1 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">Copy</button>
        </div>`;
    }
    if (link) {
        html += `<div class="pt-1"><a href="${link}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs">Open Binance / Payment Link ↗</a></div>`;
    }
    if (inst) {
        html += `<div class="text-xs text-slate-600 pt-1">${inst}</div>`;
    }
    document.getElementById('depositDetailsBox').innerHTML = html;
}

const depSel = document.getElementById('depositMethodSelect');
if (depSel) selectDepositDropdown(depSel);
</script>
@endpush
