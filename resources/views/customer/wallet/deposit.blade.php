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
                        <label class="block text-sm font-semibold text-slate-800 mb-2">1. Select Deposit Method</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($depositMethods as $idx => $pm)
                                <label class="pmCard cursor-pointer border rounded-xl p-3.5 flex items-center gap-3 transition hover:border-emerald-500 {{ $idx === 0 ? 'border-emerald-600 bg-emerald-50/50 ring-1 ring-emerald-500' : 'border-slate-200 bg-white' }}">
                                    <input type="radio" name="payment_method_id" value="{{ $pm->id }}" @checked($idx === 0)
                                           data-account="{{ $pm->account_number }}"
                                           data-link="{{ $pm->payment_link }}"
                                           data-image="{{ $pm->image_url }}"
                                           data-name="{{ $pm->name }}"
                                           data-currency="{{ $pm->currency ?? 'BDT' }}"
                                           data-type="{{ $pm->account_type }}"
                                           data-instructions="{{ $pm->instructions }}"
                                           onchange="selectDepositCard(this)" class="sr-only">
                                    @if($pm->image_url)
                                        <img src="{{ $pm->image_url }}" alt="{{ $pm->name }}" class="w-10 h-10 rounded-lg object-contain border border-slate-200 bg-white p-0.5 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($pm->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $pm->name }}</div>
                                        <div class="text-[11px] text-slate-500 font-medium">{{ $pm->currency ?? 'BDT' }} {{ $pm->account_type ? '• '.$pm->account_type : '' }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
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
function selectDepositCard(input) {
    document.querySelectorAll('.pmCard').forEach(el => {
        el.classList.remove('border-emerald-600', 'bg-emerald-50/50', 'ring-1', 'ring-emerald-500');
        el.classList.add('border-slate-200', 'bg-white');
    });
    input.closest('.pmCard')?.classList.remove('border-slate-200', 'bg-white');
    input.closest('.pmCard')?.classList.add('border-emerald-600', 'bg-emerald-50/50', 'ring-1', 'ring-emerald-500');

    const acc = input.dataset.account || '';
    const link = input.dataset.link || '';
    const curr = input.dataset.currency || 'BDT';
    const type = input.dataset.type || '';
    const inst = input.dataset.instructions || '';

    document.getElementById('depAmtLabel').textContent = curr === 'USDT' ? 'Amount (USDT $) *' : 'Amount (BDT ৳) *';
    document.getElementById('depSenderLabel').textContent = curr === 'USDT' ? 'Your Binance ID / Sender Wallet *' : 'Your Sender Number *';

    let html = '';
    if (acc) {
        html += `<div class="flex flex-wrap items-center justify-between gap-2">
            <div><span class="text-slate-500 text-xs">${curr === 'USDT' ? 'Binance ID / TRC20 Address:' : 'Send Money To:'}</span> <strong class="font-mono text-slate-900 select-all ml-1">${acc}</strong> ${type ? `<span class="text-xs text-slate-500">(${type})</span>` : ''}</div>
            <button type="button" onclick="navigator.clipboard?.writeText('${acc}'); window.showToast?.('success','Copied','Account ID copied to clipboard.',2000)" class="px-3 py-1 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">Copy</button>
        </div>`;
    }
    if (link) {
        html += `<div><a href="${link}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs">Open Binance / Payment Link ↗</a></div>`;
    }
    if (inst) {
        html += `<div class="text-xs text-slate-600">${inst}</div>`;
    }
    document.getElementById('depositDetailsBox').innerHTML = html || '<div class="text-xs text-slate-500">Enter your transfer details below.</div>';
}

const firstChecked = document.querySelector('input[name="payment_method_id"]:checked');
if (firstChecked) selectDepositCard(firstChecked);
</script>
@endpush
