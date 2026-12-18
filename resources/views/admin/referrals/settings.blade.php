@extends('admin.layouts.app')

@section('title', 'Referral Settings & Commission Levels')
@section('header', 'Referral Settings & Dynamic Commission Levels')

@section('content')
<div class="flex flex-wrap gap-2 text-xs font-semibold">
    <a href="{{ route('admin.referrals.dashboard') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Dashboard</a>
    <a href="{{ route('admin.referrals.settings') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white">Settings & Commission Levels</a>
    <a href="{{ route('admin.referrals.commissions') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Commissions</a>
    <a href="{{ route('admin.referrals.users') }}" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">Referral Users</a>
</div>

<!-- 1. Global Referral Settings -->
<div class="bg-white rounded-xl border border-slate-200 p-6">
    <h3 class="font-bold text-slate-900 mb-1">Global Referral & Withdrawal Policy</h3>
    <p class="text-xs text-slate-500 mb-4">Changing these settings never alters existing commissions; each purchase keeps an immutable rule snapshot.</p>
    <form method="POST" action="{{ route('admin.referrals.settings.update') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Max Active Levels *</label>
            <input type="number" min="1" max="20" name="max_active_levels" value="{{ $settings->max_active_levels }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Attribution Validity (Days) *</label>
            <input type="number" min="1" max="365" name="attribution_validity_days" value="{{ $settings->attribution_validity_days }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Commission Hold Days *</label>
            <input type="number" min="0" max="90" name="commission_hold_days" value="{{ $settings->commission_hold_days }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Max Total Commission Cap (%) *</label>
            <input type="number" step="0.01" min="0" max="100" name="max_total_commission_percent" value="{{ $settings->max_total_commission_percent }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Min Referral Withdrawal (BDT)</label>
            <input type="number" step="0.01" min="0" name="min_referral_withdrawal" value="{{ $settings->min_referral_withdrawal }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Max Referral Withdrawal (BDT)</label>
            <input type="number" step="0.01" min="0" name="max_referral_withdrawal" value="{{ $settings->max_referral_withdrawal }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Withdrawal Processing Fee (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="referral_withdrawal_fee_percent" value="{{ $settings->referral_withdrawal_fee_percent }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Daily Withdrawal Limit</label>
            <input type="number" min="1" max="50" name="daily_withdrawal_limit" value="{{ $settings->daily_withdrawal_limit }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="md:col-span-4 flex flex-wrap items-center justify-between gap-4 pt-2 border-t border-slate-100">
            <div class="flex flex-wrap gap-6 text-sm text-slate-700">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="is_enabled" value="1" @checked($settings->is_enabled) class="rounded border-slate-300">
                    Referral System Active
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="auto_approve_commissions" value="1" @checked($settings->auto_approve_commissions) class="rounded border-slate-300">
                    Auto-Approve Clean Commissions
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="package_wise_commission_enabled" value="1" @checked($settings->package_wise_commission_enabled) class="rounded border-slate-300">
                    Enable Package-Wise Commission Overrides
                </label>
            </div>
            <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Save Settings</button>
        </div>
    </form>
</div>

<!-- 2. Dynamic Global Commission Levels -->
<div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
    <div>
        <h3 class="font-bold text-slate-900">Global Multi-Level Commission Configuration</h3>
        <p class="text-xs text-slate-500">Add or update unlimited referral levels (e.g. Level 1 = 10%, Level 2 = 5%, Level 3 = 2%, or Fixed BDT amounts).</p>
    </div>

    <form method="POST" action="{{ route('admin.referrals.levels.store') }}" class="grid grid-cols-1 md:grid-cols-7 gap-3 items-end bg-slate-50 p-4 rounded-xl border border-slate-200">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Level # *</label>
            <input type="number" min="1" max="20" name="level_number" value="{{ ($levels->max('level_number') ?? 0) + 1 }}" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Level Name *</label>
            <input type="text" name="level_name" placeholder="Direct Referral" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Type *</label>
            <select name="commission_type" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed (BDT)</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Value *</label>
            <input type="number" step="0.01" min="0" name="commission_value" required placeholder="10" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Min Purchase</label>
            <input type="number" step="0.01" min="0" name="min_purchase_amount" value="0" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Max Cap (BDT)</label>
            <input type="number" step="0.01" min="0" name="max_commission_amount" placeholder="Optional" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
        </div>
        <input type="hidden" name="calculation_basis" value="net_amount">
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Save Level</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Level</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Commission</th>
                    <th class="px-4 py-3">Min Purchase / Max Cap</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($levels as $lvl)
                    <tr>
                        <td class="px-4 py-3 font-bold text-indigo-700">Level {{ $lvl->level_number }}</td>
                        <td class="px-4 py-3 font-medium">{{ $lvl->level_name }}</td>
                        <td class="px-4 py-3 font-bold text-emerald-700">
                            {{ $lvl->commission_type === 'percentage' ? rtrim(rtrim(number_format((float) $lvl->commission_value, 2), '0'), '.').'%' : '৳'.number_format((float) $lvl->commission_value, 2) }}
                            <span class="text-xs font-normal text-slate-500">({{ ucfirst($lvl->commission_type) }})</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            Min: ৳{{ number_format((float) $lvl->min_purchase_amount, 0) }} •
                            Cap: {{ $lvl->max_commission_amount ? '৳'.number_format((float) $lvl->max_commission_amount, 0) : 'No Cap' }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $lvl->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $lvl->is_active ? 'Active' : 'Disabled' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2 text-xs">
                            <form method="POST" action="{{ route('admin.referrals.levels.toggle', $lvl) }}" class="inline">
                                @csrf
                                <button class="text-amber-600 hover:underline font-medium">{{ $lvl->is_active ? 'Disable' : 'Enable' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.referrals.levels.destroy', $lvl) }}" class="inline" onsubmit="return confirm('Delete Level {{ $lvl->level_number }}?')">
                                @csrf @method('DELETE')
                                <button class="text-rose-600 hover:underline font-medium">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">No levels configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- 3. Package-Wise Commission Overrides -->
<div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
    <div>
        <h3 class="font-bold text-slate-900">Package-Wise Commission Overrides</h3>
        <p class="text-xs text-slate-500">Optional: set different Level 1 / Level 2 / Level 3 rates for specific packages (e.g. Premium 12%, Professional 15%). Unset combinations automatically use the Global Level rate above.</p>
    </div>

    <form method="POST" action="{{ route('admin.referrals.package_rules.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end bg-slate-50 p-4 rounded-xl border border-slate-200">
        @csrf
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-slate-700 mb-1">Subscription Package *</label>
            <select name="subscription_plan_id" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                @foreach($plans as $pl)
                    <option value="{{ $pl->id }}">{{ $pl->name }} (৳{{ number_format((float) $pl->price_bdt, 0) }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Level # *</label>
            <input type="number" min="1" max="20" name="level_number" value="1" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Type *</label>
            <select name="commission_type" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed (BDT)</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Rate / Amount *</label>
            <input type="number" step="0.01" min="0" name="commission_value" required placeholder="12" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">Save Rule</button>
    </form>

    @if($packageRules->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($plans as $pl)
                @php $rules = $packageRules->get($pl->id, collect()); @endphp
                @if($rules->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl p-4 space-y-2">
                        <div class="font-bold text-slate-900 text-sm">{{ $pl->name }} <span class="text-xs font-normal text-slate-500">(৳{{ number_format((float) $pl->price_bdt, 0) }})</span></div>
                        @foreach($rules->sortBy('level_number') as $rule)
                            <div class="flex items-center justify-between text-xs bg-slate-50 px-2.5 py-1.5 rounded-lg">
                                <span><strong>Level {{ $rule->level_number }}:</strong> {{ $rule->commission_type === 'percentage' ? $rule->commission_value.'%' : '৳'.$rule->commission_value }}</span>
                                <form method="POST" action="{{ route('admin.referrals.package_rules.destroy', $rule) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline">Remove</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
@endsection
