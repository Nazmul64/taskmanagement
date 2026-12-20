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

                        <details class="mt-2">
                            <summary class="text-xs font-semibold text-indigo-600 cursor-pointer hover:underline">Edit Details / Upload Logo</summary>
                            <form method="POST" action="{{ route('admin.payment_methods.update', $method) }}" enctype="multipart/form-data" class="mt-2 p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2 max-w-xl">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <input type="text" name="name" value="{{ $method->name }}" required placeholder="Method Name" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                    <input type="text" name="method_type" list="pmTypesList" value="{{ $method->method_type }}" placeholder="Type (bKash/Nagad/Binance)" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                    <select name="currency" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        @foreach(['BDT', 'USDT', 'BOTH'] as $ck)
                                            <option value="{{ $ck }}" @selected(($method->currency ?? 'BDT') === $ck)>{{ $ck }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="text" name="account_number" value="{{ $method->account_number }}" placeholder="Account # / Binance ID / TRC20 Address" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono">
                                    <input type="text" name="account_type" value="{{ $method->account_type }}" placeholder="Network / Account Type" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                </div>
                                <input type="text" name="payment_link" value="{{ $method->payment_link }}" placeholder="Binance Pay Link / Payment URL (https://...)" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                <input type="text" name="instructions" value="{{ $method->instructions }}" placeholder="Customer Instructions" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                <div>
                                    <label class="text-[11px] font-semibold text-slate-600 block mb-0.5">Replace Logo Image (`public/uploads/payment_method/`)</label>
                                    <input type="file" name="image" accept="image/*" class="text-xs">
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <div class="flex items-center gap-3 text-xs">
                                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="supports_deposit" value="1" @checked($method->supports_deposit)> Deposit</label>
                                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="supports_withdrawal" value="1" @checked($method->supports_withdrawal)> Withdraw</label>
                                        <label class="inline-flex items-center gap-1">Fee %: <input type="number" step="0.01" min="0" max="100" name="withdrawal_commission_percent" value="{{ $method->withdrawal_commission_percent }}" class="w-16 rounded border border-slate-300 bg-white px-1.5 py-0.5 text-xs"></label>
                                    </div>
                                    <button type="submit" class="px-3 py-1.5 rounded bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Save Method</button>
                                </div>
                            </form>
                        </details>
                    </td>
                    <td class="px-4 py-3 align-top text-xs space-y-1">
                        <div>
                            <span class="px-2 py-0.5 rounded font-bold {{ ($method->currency ?? 'BDT') === 'USDT' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-50 text-indigo-700' }}">
                                {{ $method->currency ?? 'BDT' }}
                            </span>
                        </div>
                        <div class="text-slate-500">{{ str_replace('_', ' ', $method->method_type ?? 'mobile_banking') }}</div>
                    </td>
                    <td class="px-4 py-3 align-top">
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                            {{ rtrim(rtrim(number_format((float) $method->withdrawal_commission_percent, 2), '0'), '.') }}%
                        </span>
                    </td>
                    <td class="px-4 py-3 align-top">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $method->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $method->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right align-top space-x-2 text-xs whitespace-nowrap">
                        <form method="POST" action="{{ route('admin.payment_methods.toggle', $method) }}" class="inline">
                            @csrf
                            <button class="text-amber-600 hover:underline font-medium">{{ $method->is_active ? 'Disable' : 'Enable' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.payment_methods.destroy', $method) }}" class="inline" onsubmit="return confirm('Delete this payment method?')">
                            @csrf @method('DELETE')
                            <button class="text-rose-600 hover:underline font-medium">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No payment methods configured yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
