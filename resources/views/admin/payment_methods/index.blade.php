@extends('admin.layouts.app')

@section('title', 'Payment Methods & Withdrawal Commission')
@section('header', 'Dynamic Payment Methods & Withdrawal Commission')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <h3 class="font-semibold text-slate-900 mb-1">Add New Payment Method</h3>
    <p class="text-xs text-slate-500 mb-4">Any active payment method you configure here (bKash, Nagad, Rocket, Bank, Manual, etc.) automatically appears on both Website and Flutter App with your Account Number & Withdrawal Commission %.</p>

    <form method="POST" action="{{ route('admin.payment_methods.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Method Name *</label>
            <input type="text" name="name" required placeholder="e.g. bKash Personal / Nagad / Rocket / Bank" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Admin Receiving Number / Account *</label>
            <input type="text" name="account_number" placeholder="e.g. 017XXXXXXXX or Bank A/C" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Account Type</label>
            <input type="text" name="account_type" placeholder="e.g. Personal / Agent / Merchant" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Withdrawal Commission (%) *</label>
            <input type="number" step="0.01" min="0" max="100" name="withdrawal_commission_percent" value="5" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-slate-700 mb-1">Payment Instructions (Shown to Customers)</label>
            <input type="text" name="instructions" placeholder="e.g. Send Money to this number, then enter your TrxID & upload screenshot." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                + Add Payment Method
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Method & Account</th>
                <th class="px-4 py-3">Withdrawal Commission</th>
                <th class="px-4 py-3">Capabilities</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Quick Update & Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($methods as $method)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $method->name }}</div>
                        <div class="text-xs text-indigo-700 font-mono">{{ $method->account_number ?: 'No account number set' }} {{ $method->account_type ? "({$method->account_type})" : '' }}</div>
                        @if($method->instructions)
                            <div class="text-xs text-slate-500 mt-0.5 max-w-md">{{ $method->instructions }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                            {{ rtrim(rtrim(number_format((float) $method->withdrawal_commission_percent, 2), '0'), '.') }}% Commission
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs space-x-1">
                        @if($method->supports_deposit)
                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-medium">Deposit</span>
                        @endif
                        @if($method->supports_withdrawal)
                            <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-medium">Withdraw</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $method->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $method->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('admin.payment_methods.update', $method) }}" class="inline-flex flex-wrap items-center justify-end gap-1.5 mb-1">
                            @csrf @method('PUT')
                            <input type="hidden" name="name" value="{{ $method->name }}">
                            <input type="hidden" name="account_type" value="{{ $method->account_type }}">
                            <input type="hidden" name="instructions" value="{{ $method->instructions }}">
                            <input type="hidden" name="supports_deposit" value="{{ $method->supports_deposit ? 1 : 0 }}">
                            <input type="hidden" name="supports_withdrawal" value="{{ $method->supports_withdrawal ? 1 : 0 }}">
                            <input type="text" name="account_number" value="{{ $method->account_number }}" placeholder="Account #" class="w-32 rounded border border-slate-300 px-2 py-1 text-xs">
                            <input type="number" step="0.01" min="0" max="100" name="withdrawal_commission_percent" value="{{ $method->withdrawal_commission_percent }}" class="w-16 rounded border border-slate-300 px-2 py-1 text-xs" title="Withdrawal Commission %">
                            <button class="px-2.5 py-1 rounded bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700">Save</button>
                        </form>
                        <div class="space-x-2 text-xs">
                            <form method="POST" action="{{ route('admin.payment_methods.toggle', $method) }}" class="inline">
                                @csrf
                                <button class="text-amber-600 hover:underline font-medium">{{ $method->is_active ? 'Disable' : 'Enable' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.payment_methods.destroy', $method) }}" class="inline" onsubmit="return confirm('Delete this payment method?')">
                                @csrf @method('DELETE')
                                <button class="text-rose-600 hover:underline font-medium">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No payment methods configured yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
