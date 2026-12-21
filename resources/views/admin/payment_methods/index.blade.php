@extends('admin.layouts.app')

@section('title', 'Payment Methods & Withdrawal Commission')
@section('header', 'Dynamic Payment Methods (bKash, Nagad, Binance, TRC20)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 w-full">
    <h3 class="font-semibold text-slate-900 mb-1">Add New Payment Method</h3>
    <p class="text-xs text-slate-500 mb-4">Add any payment method (bKash, Nagad, Rocket, <strong>Binance Pay</strong>, <strong>TRC20</strong>, Bank) with a logo image saved in <code class="px-1.5 py-0.5 bg-slate-100 rounded text-emerald-700">public/uploads/payment_method/</code>. Synced automatically to Website & Flutter App.</p>

    <form method="POST" action="{{ route('admin.payment_methods.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Method Name *</label>
            <input type="text" name="name" required placeholder="e.g. bKash / Nagad / Binance Pay / TRC20" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Method Type (Custom or Preset) *</label>
            <input type="text" name="method_type" list="pmTypesList" required value="mobile_banking" placeholder="e.g. bKash / Nagad / Binance / TRC20" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <datalist id="pmTypesList">
                <option value="bKash"></option>
                <option value="Nagad"></option>
                <option value="Rocket"></option>
                <option value="Binance Pay"></option>
                <option value="TRC20 (USDT)"></option>
                <option value="Bank Transfer"></option>
                <option value="Manual"></option>
            </datalist>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Currency *</label>
            <select name="currency" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="BDT">BDT (৳)</option>
                <option value="USDT">USDT ($)</option>
                <option value="BOTH">Both (BDT & USDT)</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Account # / Binance Pay ID / TRC20 Address</label>
            <input type="text" name="account_number" placeholder="e.g. 017XXXXXXXX / Binance ID / T..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Binance Pay Link / Payment URL (Optional)</label>
            <input type="text" name="payment_link" placeholder="https://app.binance.com/..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Payment Method Logo Image</label>
            <input type="file" name="image" accept="image/*" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-slate-50">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Account Type / Network Label</label>
            <input type="text" name="account_type" placeholder="e.g. Personal / Agent / TRC20" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Withdrawal Commission (%) *</label>
            <input type="number" step="0.01" min="0" max="100" name="withdrawal_commission_percent" value="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Min Withdrawal (BDT)</label>
            <input type="number" step="0.01" min="0" name="min_withdrawal_amount" placeholder="e.g. 200 (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Max Withdrawal (BDT)</label>
            <input type="number" step="0.01" min="0" name="max_withdrawal_amount" placeholder="e.g. 50000 (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="md:col-span-3">
            <label class="block text-xs font-medium text-slate-700 mb-1">Payment Instructions</label>
            <input type="text" name="instructions" placeholder="Send money/USDT then submit TrxID & screenshot." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="md:col-span-3 flex flex-wrap items-center justify-between gap-4 pt-1">
            <div class="flex items-center gap-6 text-sm text-slate-700">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="supports_deposit" value="1" checked class="rounded border-slate-300">
                    Enable for Deposits & Packages
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="supports_withdrawal" value="1" checked class="rounded border-slate-300">
                    Enable for Withdrawals
                </label>
            </div>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                + Add Payment Method
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto w-full">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Logo</th>
                <th class="px-4 py-3">Method & Account / Link</th>
                <th class="px-4 py-3">Type / Currency</th>
                <th class="px-4 py-3">Commission</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($methods as $method)
                <tr>
                    <td class="px-4 py-3 align-top">
                        @if($method->image_url)
                            <img src="{{ $method->image_url }}" alt="{{ $method->name }}" class="w-12 h-12 rounded-lg object-contain border border-slate-200 bg-white p-1">
                        @else
                            <div class="w-12 h-12 rounded-lg bg-slate-100 text-slate-400 text-[10px] font-bold flex items-center justify-center border border-slate-200">NO IMG</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 align-top">
                        <div class="font-semibold text-slate-900">{{ $method->name }}</div>
                        <div class="text-xs text-indigo-700 font-mono break-all">{{ $method->account_number ?: 'No ID/address set yet' }} {{ $method->account_type ? "({$method->account_type})" : '' }}</div>
                        @if($method->payment_link)
                            <a href="{{ $method->payment_link }}" target="_blank" class="text-[11px] text-sky-600 hover:underline break-all block mt-0.5">🔗 {{ $method->payment_link }}</a>
                        @endif
                        @if($method->instructions)
                            <div class="text-xs text-slate-500 mt-0.5 max-w-md">{{ $method->instructions }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 align-top text-xs space-y-1">
                        <div>
                            <span class="px-2 py-0.5 rounded font-bold {{ ($method->currency ?? 'BDT') === 'USDT' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-50 text-indigo-700' }}">
                                {{ $method->currency ?? 'BDT' }}
                            </span>
                        </div>
                        <div class="text-slate-500">{{ str_replace('_', ' ', $method->method_type ?? 'mobile_banking') }}</div>
                    </td>
                    <td class="px-4 py-3 align-top space-y-1">
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold inline-block">
                            {{ rtrim(rtrim(number_format((float) $method->withdrawal_commission_percent, 2), '0'), '.') }}%
                        </span>
                        @if($method->min_withdrawal_amount !== null || $method->max_withdrawal_amount !== null)
                            <div class="text-[10px] text-slate-500 whitespace-nowrap">
                                Min: {{ $method->min_withdrawal_amount !== null ? '৳'.number_format((float) $method->min_withdrawal_amount, 0) : '—' }}
                                • Max: {{ $method->max_withdrawal_amount !== null ? '৳'.number_format((float) $method->max_withdrawal_amount, 0) : '∞' }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3 align-top">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $method->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $method->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right align-top space-x-1.5 text-xs whitespace-nowrap">
                        <button type="button"
                                data-edit="{{ json_encode([
                                    'action' => route('admin.payment_methods.update', $method),
                                    'name' => $method->name,
                                    'method_type' => $method->method_type ?? 'mobile_banking',
                                    'currency' => $method->currency ?? 'BDT',
                                    'account_number' => $method->account_number ?? '',
                                    'account_type' => $method->account_type ?? '',
                                    'payment_link' => $method->payment_link ?? '',
                                    'instructions' => $method->instructions ?? '',
                                    'commission' => (float) $method->withdrawal_commission_percent,
                                    'min_withdrawal' => $method->min_withdrawal_amount !== null ? (float) $method->min_withdrawal_amount : '',
                                    'max_withdrawal' => $method->max_withdrawal_amount !== null ? (float) $method->max_withdrawal_amount : '',
                                    'supports_deposit' => (bool) $method->supports_deposit,
                                    'supports_withdrawal' => (bool) $method->supports_withdrawal,
                                    'image_url' => $method->image_url ?? '',
                                ]) }}"
                                onclick="openPmEditModal(JSON.parse(this.dataset.edit))"
                                class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold">
                            Edit
                        </button>
                        <form method="POST" action="{{ route('admin.payment_methods.toggle', $method) }}" class="inline">
                            @csrf
                            <button class="px-2.5 py-1 rounded bg-amber-50 text-amber-700 hover:bg-amber-100 font-semibold">{{ $method->is_active ? 'Disable' : 'Enable' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.payment_methods.destroy', $method) }}" class="inline" onsubmit="return confirm('Delete this payment method?')">
                            @csrf @method('DELETE')
                            <button class="px-2.5 py-1 rounded bg-rose-50 text-rose-600 hover:bg-rose-100 font-semibold">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No payment methods configured yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Edit Payment Method Modal -->
<div id="pmEditModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target === this) closePmEditModal()">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900">Edit Payment Method</h3>
            <button type="button" onclick="closePmEditModal()" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <form id="pmEditForm" method="POST" enctype="multipart/form-data" class="p-5 space-y-3">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Method Name *</label>
                    <input type="text" name="name" id="pmEditName" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Type *</label>
                    <input type="text" name="method_type" id="pmEditType" list="pmTypesList" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Currency *</label>
                    <select name="currency" id="pmEditCurrency" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="BDT">BDT (৳)</option>
                        <option value="USDT">USDT ($)</option>
                        <option value="BOTH">Both</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Account # / Binance ID / TRC20</label>
                    <input type="text" name="account_number" id="pmEditAccount" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Network / Account Type</label>
                    <input type="text" name="account_type" id="pmEditAccountType" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Binance Pay Link / Payment URL</label>
                <input type="text" name="payment_link" id="pmEditLink" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Customer Instructions</label>
                <input type="text" name="instructions" id="pmEditInstructions" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Commission (%) *</label>
                    <input type="number" step="0.01" min="0" max="100" name="withdrawal_commission_percent" id="pmEditCommission" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Min Withdraw (৳)</label>
                    <input type="number" step="0.01" min="0" name="min_withdrawal_amount" id="pmEditMinW" placeholder="Optional" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Max Withdraw (৳)</label>
                    <input type="number" step="0.01" min="0" name="max_withdrawal_amount" id="pmEditMaxW" placeholder="Optional" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Replace Logo Image</label>
                <input type="file" name="image" accept="image/*" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-slate-50">
            </div>
            <div id="pmEditLogoPreview" class="hidden flex items-center gap-2 text-xs text-slate-500">
                <img src="" alt="Logo" class="w-10 h-10 object-contain rounded border border-slate-200 p-0.5">
                <span>Current logo</span>
            </div>
            <div class="flex flex-wrap items-center gap-5 pt-1 text-sm text-slate-700">
                <label class="inline-flex items-center gap-2"><input type="checkbox" name="supports_deposit" value="1" id="pmEditDeposit" class="rounded border-slate-300"> Enable for Deposits</label>
                <label class="inline-flex items-center gap-2"><input type="checkbox" name="supports_withdrawal" value="1" id="pmEditWithdraw" class="rounded border-slate-300"> Enable for Withdrawals</label>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closePmEditModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openPmEditModal(data) {
        document.getElementById('pmEditForm').action = data.action;
        document.getElementById('pmEditName').value = data.name;
        document.getElementById('pmEditType').value = data.method_type;
        document.getElementById('pmEditCurrency').value = data.currency;
        document.getElementById('pmEditAccount').value = data.account_number;
        document.getElementById('pmEditAccountType').value = data.account_type;
        document.getElementById('pmEditLink').value = data.payment_link;
        document.getElementById('pmEditInstructions').value = data.instructions;
        document.getElementById('pmEditCommission').value = data.commission;
        document.getElementById('pmEditMinW').value = data.min_withdrawal ?? '';
        document.getElementById('pmEditMaxW').value = data.max_withdrawal ?? '';
        document.getElementById('pmEditDeposit').checked = data.supports_deposit;
        document.getElementById('pmEditWithdraw').checked = data.supports_withdrawal;
        const preview = document.getElementById('pmEditLogoPreview');
        if (data.image_url) {
            preview.querySelector('img').src = data.image_url;
            preview.classList.remove('hidden');
        } else {
            preview.classList.add('hidden');
        }
        document.getElementById('pmEditModal').classList.remove('hidden');
    }
    function closePmEditModal() {
        document.getElementById('pmEditModal').classList.add('hidden');
    }
</script>
@endsection
