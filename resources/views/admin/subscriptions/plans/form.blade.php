@extends('admin.layouts.app')

@section('title', $plan ? 'Edit Subscription Package' : 'Create Subscription Package')
@section('header', $plan ? "Edit Package: {$plan->name}" : 'Create New Subscription Package')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-6 max-w-4xl">
    <form method="POST" enctype="multipart/form-data" action="{{ $plan ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="space-y-6">
        @csrf
        @if ($plan) @method('PUT') @endif

        <!-- Basic Info + Profit Calculator -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Package Name *</label>
                <input type="text" name="name" value="{{ old('name', $plan?->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Subscription Price (BDT) *</label>
                <input type="number" step="0.01" min="0" id="priceBdtInput" name="price_bdt" value="{{ old('price_bdt', $plan?->price_bdt ?? 5000) }}" oninput="updateProfitPreview()" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Profit Percentage (%) *</label>
                <input type="number" step="0.01" min="0" max="10000" id="profitPctInput" name="profit_percentage" value="{{ old('profit_percentage', $plan?->profit_percentage ?? 40) }}" oninput="updateProfitPreview()" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <!-- Live Profit Summary Box -->
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <div>
                <span class="text-xs text-emerald-700 block">Package Cost</span>
                <strong id="calcPrice" class="text-lg text-slate-900">৳0.00</strong>
            </div>
            <div>
                <span class="text-xs text-emerald-700 block">Extra Profit</span>
                <strong id="calcProfit" class="text-lg text-emerald-700">+৳0.00</strong>
            </div>
            <div>
                <span class="text-xs text-emerald-700 block">Total Return (Cost + Profit)</span>
                <strong id="calcTotal" class="text-lg text-indigo-700">৳0.00</strong>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Duration Value *</label>
                <input type="number" min="1" name="duration_value" value="{{ old('duration_value', $plan?->duration_value ?? 30) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Duration Unit *</label>
                <select name="duration_unit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['days' => 'Days', 'months' => 'Months', 'years' => 'Years'] as $val => $label)
                        <option value="{{ $val }}" @selected(old('duration_unit', $plan?->duration_unit ?? 'days') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Daily / Cycle Task Limit *</label>
                <input type="number" min="1" id="dailyTaskLimitInput" name="daily_task_limit" value="{{ old('daily_task_limit', $plan?->daily_task_limit ?? 10) }}" oninput="updateProfitPreview()" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Per-Task Reward (BDT)</label>
                <input type="number" step="0.01" min="0" id="perTaskRewardInput" name="per_task_reward" value="{{ old('per_task_reward', $plan?->per_task_reward) }}" oninput="updateProfitPreview()" placeholder="e.g. 200 (10 tasks = ৳2,000)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="text-[11px] text-slate-500 mt-1" id="dailyEarningHint">Optional fixed reward per task for this package.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Task Reset Cooldown (Hours) *</label>
                <input type="number" min="1" max="168" name="task_reset_hours" value="{{ old('task_reset_hours', $plan?->task_reset_hours ?? 12) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="text-[11px] text-slate-500 mt-1">Hours to lock tasks after completing daily limit (e.g. 12h or 24h).</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Min Withdrawal Eligibility (BDT) *</label>
                <input type="number" step="0.01" min="0" name="min_withdrawal_eligibility" value="{{ old('min_withdrawal_eligibility', $plan?->min_withdrawal_eligibility ?? 200) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Total Task Limit (Optional)</label>
                <input type="number" min="1" name="total_task_limit" value="{{ old('total_task_limit', $plan?->total_task_limit) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Max Daily Reward Cap (Optional)</label>
                <input type="number" step="0.01" min="0" name="max_daily_reward" value="{{ old('max_daily_reward', $plan?->max_daily_reward) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <!-- Package Social & Website Visit + Ad Links -->
        <div class="border border-slate-200 rounded-xl p-4 space-y-4 bg-slate-50/70">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Package Links & Website Visit Ad Timer</h3>
                <p class="text-xs text-slate-500">Provide Facebook, YouTube, and Website links for this package. If Website Visit is enabled, a timer will run and show an Ad to click.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Facebook Page / Post URL</label>
                    <input type="url" name="facebook_url" value="{{ old('facebook_url', $plan?->facebook_url) }}" placeholder="https://facebook.com/..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">YouTube Channel / Video URL</label>
                    <input type="url" name="youtube_url" value="{{ old('youtube_url', $plan?->youtube_url) }}" placeholder="https://youtube.com/..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Website Visit URL</label>
                    <input type="url" name="website_url" value="{{ old('website_url', $plan?->website_url) }}" placeholder="https://example.com" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 py-2">
                    <input type="checkbox" name="has_website_visit" value="1" @checked(old('has_website_visit', $plan?->has_website_visit)) class="rounded border-slate-300">
                    Enable Website Visit Timer
                </label>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Website Timer (Seconds)</label>
                    <input type="number" min="0" max="3600" name="website_visit_timer_seconds" value="{{ old('website_visit_timer_seconds', $plan?->website_visit_timer_seconds ?? 30) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Post-Timer Ad Title</label>
                    <input type="text" name="ad_title" value="{{ old('ad_title', $plan?->ad_title) }}" placeholder="Click Sponsored Ad to Claim" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Post-Timer Ad URL</label>
                    <input type="url" name="ad_url" value="{{ old('ad_url', $plan?->ad_url) }}" placeholder="https://..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Package Status *</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="active" @selected(old('status', $plan?->status ?? 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $plan?->status) === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Display Order *</label>
                <input type="number" min="0" name="display_order" value="{{ old('display_order', $plan?->display_order ?? 0) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Package Image (`public/uploads/subscription`)</label>
                <input type="file" name="image" accept="image/*" onchange="previewPlanImage(this)" class="w-full text-sm">
                <div id="planImagePreviewWrap" class="mt-2 {{ $plan?->image_url ? '' : 'hidden' }}">
                    <img id="planImagePreview" src="{{ $plan?->image_url ?? '' }}" alt="Package Banner" class="h-20 rounded-lg border border-slate-200 object-cover">
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Description</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description', $plan?->description) }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Package Features (One per line)</label>
            <textarea name="features_text" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('features_text', $plan ? $plan->features->pluck('feature_label')->implode("\n") : '') }}</textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
                {{ $plan ? 'Update Package' : 'Create Package' }}
            </button>
            <a href="{{ route('admin.plans.index') }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>
</div>
<script>
function previewPlanImage(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('planImagePreview').src = e.target.result;
        document.getElementById('planImagePreviewWrap').classList.remove('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}

function updateProfitPreview() {
    const price = parseFloat(document.getElementById('priceBdtInput')?.value || 0) || 0;
    const pct = parseFloat(document.getElementById('profitPctInput')?.value || 0) || 0;
    const profit = (price * pct) / 100;
    const total = price + profit;
    document.getElementById('calcPrice').textContent = '৳' + price.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('calcProfit').textContent = '+৳' + profit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('calcTotal').textContent = '৳' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const limit = parseInt(document.getElementById('dailyTaskLimitInput')?.value || 0, 10) || 0;
    const perTask = parseFloat(document.getElementById('perTaskRewardInput')?.value || 0) || 0;
    const hint = document.getElementById('dailyEarningHint');
    if (hint) {
        if (perTask > 0 && limit > 0) {
            const cycleTotal = limit * perTask;
            hint.innerHTML = `<strong class="text-emerald-700">${limit} tasks × ৳${perTask.toFixed(2)} = ৳${cycleTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / cycle</strong>`;
        } else {
            hint.textContent = 'Optional fixed reward per task for this package.';
        }
    }
}
updateProfitPreview();
</script>
@endsection
