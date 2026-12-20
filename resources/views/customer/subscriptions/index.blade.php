@extends('customer.layouts.app')

@section('title', 'Subscription Packages')

@section('content')
    @if(session('welcome_register'))
        <div class="bg-indigo-600 text-white rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div>
                <h2 class="text-lg font-bold">Welcome to Task Platform! 🎉 (3 Free Tasks Unlocked)</h2>
                <p class="text-sm text-indigo-100 mt-1">
                    You can complete <strong>3 tasks/ads for free</strong> and earn directly to your wallet (withdrawal unlocks once you purchase any package below).
                </p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="{{ route('customer.tasks.index') }}"
                   class="px-4 py-2 rounded-xl bg-white text-indigo-700 text-sm font-bold hover:bg-indigo-50 transition">
                    Try 3 Free Tasks →
                </a>
                <a href="{{ route('customer.dashboard') }}"
                   class="px-4 py-2 rounded-xl bg-white/15 border border-white/30 text-white text-sm font-semibold hover:bg-white/25 transition">
                    Dashboard
                </a>
            </div>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Subscription Packages</h1>
            <p class="text-sm text-slate-500 mt-0.5">Choose a package to unlock daily task slots and start earning rewards.</p>
        </div>
        <a href="{{ route('customer.subscriptions.history') }}"
           class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50 transition self-start sm:self-auto">
            Subscription History →
        </a>
    </div>

    <!-- Active or Pending Subscription Banner -->
    @if($activeSubs->isNotEmpty())
        @php
            $combinedDailyLimit = $activeSubs->sum(fn ($s) => (int) ($s->plan?->daily_task_limit ?? 0));
        @endphp
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">
                        {{ $activeSubs->count() }} Active {{ $activeSubs->count() === 1 ? 'Package' : 'Packages' }}
                    </span>
                    <span class="text-xs font-semibold text-emerald-700">
                        Combined Daily Limit: {{ $combinedDailyLimit }} tasks/cycle
                    </span>
                </div>
                <div class="flex flex-wrap gap-2 pt-0.5">
                    @foreach($activeSubs as $s)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white border border-emerald-200 text-xs font-bold text-emerald-950">
                            ✓ {{ $s->plan?->name }}
                            <span class="font-normal text-emerald-700">({{ $s->plan?->daily_task_limit }} tasks • {{ $s->remaining_days }}d left)</span>
                        </span>
                    @endforeach
                </div>
                <p class="text-xs text-emerald-800">
                    You can purchase additional packages below to increase your daily task limit.
                </p>
            </div>
            <a href="{{ route('customer.tasks.index') }}"
               class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shrink-0 transition">
                Go to Tasks →
            </a>
        </div>
    @elseif($pendingSub)
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">
                    Pending Admin Verification
                </span>
                <h2 class="text-lg font-bold text-amber-950 mt-1">{{ $pendingSub->plan?->name }}</h2>
                <p class="text-sm text-amber-800 mt-0.5">
                    Code: <span class="font-mono">{{ $pendingSub->subscription_code }}</span>
                    • Your payment is currently being verified by Admin.
                </p>
            </div>
            <a href="{{ route('customer.subscriptions.history') }}"
               class="px-4 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 shrink-0 transition">
                View History
            </a>
        </div>
    @endif

    <!-- Plans Grid -->
    @if($plans->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
            No active subscription packages available right now.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($plans as $plan)
                @php
                    $isCurrent = in_array((int) $plan->id, $activePlanIds ?? [], true);
                @endphp
                <div class="bg-white rounded-2xl border {{ $isCurrent ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-200' }} shadow-sm flex flex-col overflow-hidden">
                    @if($plan->image_url)
                        <div class="w-full bg-slate-50 border-b border-slate-100">
                            <img src="{{ $plan->image_url }}" loading="lazy" alt="{{ $plan->name }}" class="w-full h-auto object-contain block">
                        </div>
                    @endif
                    <div class="p-6 flex-1 flex flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h3>
                            <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold shrink-0">
                                {{ $plan->duration_label }}
                            </span>
                        </div>

                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-3xl font-extrabold text-slate-900">৳{{ number_format((float) $plan->price_bdt, 2) }}</span>
                            <span class="text-xs text-slate-500">/ {{ $plan->duration_label }}</span>
                        </div>

                        @if((float) $plan->profit_percentage > 0)
                            <div class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs">
                                <div class="flex items-center justify-between text-emerald-800 font-semibold">
                                    <span>Extra Profit ({{ rtrim(rtrim(number_format((float) $plan->profit_percentage, 2), '0'), '.') }}%)</span>
                                    <span>+৳{{ number_format($plan->profit_amount, 2) }}</span>
                                </div>
                                <div class="flex items-center justify-between text-indigo-800 font-bold mt-1">
                                    <span>Total Return in {{ $plan->duration_label }}</span>
                                    <span>৳{{ number_format($plan->total_return_amount, 2) }}</span>
                                </div>
                            </div>
                        @endif

                        @if($plan->facebook_url || $plan->youtube_url || $plan->website_url)
                            <div class="mt-3 flex flex-wrap gap-1.5 text-[11px]">
                                @if($plan->facebook_url)
                                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold">Facebook Tasks</span>
                                @endif
                                @if($plan->youtube_url)
                                    <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 font-semibold">YouTube Tasks</span>
                                @endif
                                @if($plan->has_website_visit || $plan->website_url)
                                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-semibold">Web Visit ({{ $plan->website_visit_timer_seconds }}s + Ad)</span>
                                @endif
                            </div>
                        @endif

                        @if($plan->description)
                            <p class="mt-3 text-sm text-slate-600">{{ $plan->description }}</p>
                        @endif

                        <ul class="mt-4 space-y-2 text-sm text-slate-700 border-t border-slate-100 pt-4 flex-1">
                            @if($plan->per_task_reward && (float) $plan->per_task_reward > 0)
                                <li class="flex items-center justify-between text-emerald-700 font-semibold">
                                    <span>Per-Task Reward</span>
                                    <span>৳{{ number_format((float) $plan->per_task_reward, 2) }} ({{ $plan->daily_task_limit }} tasks = ৳{{ number_format((float) $plan->daily_earning_amount, 2) }})</span>
                                </li>
                            @endif
                            <li class="flex items-center justify-between text-slate-600">
                                <span>Task Reset Cycle</span>
                                <span class="font-semibold text-slate-900">Every {{ (int) ($plan->task_reset_hours ?? 12) }} Hours</span>
                            </li>
                            <li class="flex items-center justify-between">
                                <span class="text-slate-500">Daily Task Limit</span>
                                <span class="font-semibold">{{ $plan->daily_task_limit }} / day</span>
                            </li>
                            @if($plan->total_task_limit)
                                <li class="flex items-center justify-between">
                                    <span class="text-slate-500">Total Task Limit</span>
                                    <span class="font-semibold">{{ $plan->total_task_limit }} tasks</span>
                                </li>
                            @endif
                            @if($plan->max_daily_reward)
                                <li class="flex items-center justify-between">
                                    <span class="text-slate-500">Max Daily Reward</span>
                                    <span class="font-semibold text-emerald-600">৳{{ number_format((float) $plan->max_daily_reward, 2) }}</span>
                                </li>
                            @endif
                            <li class="flex items-center justify-between">
                                <span class="text-slate-500">Min Withdrawal</span>
                                <span class="font-semibold">৳{{ number_format((float) $plan->min_withdrawal_eligibility, 2) }}</span>
                            </li>
                            @foreach($plan->features as $feature)
                                <li class="flex items-center justify-between">
                                    <span class="text-slate-500">{{ $feature->feature_label }}</span>
                                    <span class="font-medium text-slate-800">{{ $feature->feature_value }}</span>
                                </li>
                            @endforeach
                        </ul>

                        @php
                            $hasEnoughWallet = (float) auth()->user()->wallet_balance >= (float) $plan->price_bdt;
                        @endphp
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            @if($isCurrent)
                                <button type="button"
                                        onclick="showAlreadyPurchasedSwal(@js($plan->name))"
                                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-100 text-emerald-800 border border-emerald-300 text-sm font-bold cursor-pointer hover:bg-emerald-200 transition">
                                    ✓ Already Purchased (Active Package)
                                </button>
                            @elseif($hasEnoughWallet)
                                <form method="POST" action="{{ route('customer.subscriptions.purchase_wallet') }}"
                                      onsubmit="return confirmWalletBuySwal(event, this, @js($plan->name), @js(number_format((float) $plan->price_bdt, 2)))">
                                    @csrf
                                    <input type="hidden" name="subscription_plan_id" value="{{ $plan->id }}">
                                    <button type="submit"
                                            class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                                        Buy This Package (From Wallet)
                                    </button>
                                </form>
                            @else
                                <button type="button"
                                        onclick="openPurchaseModal({{ $plan->id }}, @js($plan->name), {{ (float) $plan->price_bdt }}, @js($plan->duration_label))"
                                        class="w-full py-2.5 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold shadow-sm transition">
                                    Deposit & Buy Package (Need ৳{{ number_format(max(0, (float) $plan->price_bdt - (float) auth()->user()->wallet_balance), 0) }} more)
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Purchase Modal -->
    <div id="purchaseModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Purchase Subscription</h3>
                    <p id="modalPlanSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closePurchaseModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold px-2">&times;</button>
            </div>

            <form method="POST" action="{{ route('customer.subscriptions.purchase') }}" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                @csrf
                <input type="hidden" name="subscription_plan_id" id="modalPlanId" value="{{ old('subscription_plan_id', $selectedPlanId) }}">

                <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-3.5 text-xs text-indigo-900">
                    Send the exact package amount via your chosen payment method, then enter the <strong>Transaction ID</strong> and upload a payment screenshot (optional but recommended for faster Admin approval).
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Payment Method (Set by Admin)</label>
                    <select name="payment_method" id="subPaymentMethodSelect" onchange="updateSubMethodInfo()" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @forelse($paymentMethods as $pm)
                            <option value="{{ $pm->code }}"
                                    data-account="{{ $pm->account_number }}"
                                    data-type="{{ $pm->account_type }}"
                                    data-instructions="{{ $pm->instructions }}"
                                    @selected(old('payment_method') === $pm->code)>
                                {{ $pm->name }} {{ $pm->account_number ? "({$pm->account_number})" : '' }}
                            </option>
                        @empty
                            <option value="manual">Manual Payment</option>
                        @endforelse
                    </select>
                    <div id="subMethodDetails" class="mt-2 hidden rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs text-slate-700"></div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Sender Number / Account</label>
                    <input type="text" name="sender_number" value="{{ old('sender_number', auth()->user()->phone) }}" required
                           placeholder="e.g. 017XXXXXXXX"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Transaction ID (TrxID)</label>
                    <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" required
                           placeholder="e.g. 9G8H7J6K5L"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Payment Screenshot / Receipt (JPG, PNG, PDF • Max 5MB)</label>
                    <input type="file" name="payment_proof" id="paymentProofInput" accept=".jpg,.jpeg,.png,.pdf"
                           onchange="previewPaymentProof(this)"
                           class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <div id="paymentProofPreview" class="mt-3 hidden"></div>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" onclick="closePurchaseModal()"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-sm">
                        Submit Payment for Verification
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openPurchaseModal(planId, planName, price, duration) {
        document.getElementById('modalPlanId').value = planId;
        const formattedPrice = Number(price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('modalPlanSubtitle').textContent = `${planName} — ৳${formattedPrice} (${duration})`;
        document.getElementById('purchaseModal').classList.remove('hidden');
        updateSubMethodInfo();
    }

    function updateSubMethodInfo() {
        const sel = document.getElementById('subPaymentMethodSelect');
        const box = document.getElementById('subMethodDetails');
        if (!sel || !box) return;
        const opt = sel.options[sel.selectedIndex];
        const acc = opt?.dataset?.account || '';
        const type = opt?.dataset?.type || '';
        const inst = opt?.dataset?.instructions || '';
        if (!acc && !inst) {
            box.classList.add('hidden');
            return;
        }
        box.classList.remove('hidden');
        box.innerHTML = `${acc ? `<div><strong>Send To:</strong> <span class="font-mono text-indigo-700">${acc}</span> ${type ? `(${type})` : ''}</div>` : ''}${inst ? `<div class="mt-1 text-slate-600">${inst}</div>` : ''}`;
    }

    function closePurchaseModal() {
        document.getElementById('purchaseModal').classList.add('hidden');
    }

    function previewPaymentProof(input) {
        const box = document.getElementById('paymentProofPreview');
        box.innerHTML = '';
        if (!input.files || !input.files[0]) {
            box.classList.add('hidden');
            return;
        }
        const file = input.files[0];
        box.classList.remove('hidden');
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = e => {
                box.innerHTML = `<img src="${e.target.result}" class="max-h-44 rounded-xl border border-slate-200 shadow-sm">`;
            };
            reader.readAsDataURL(file);
        } else {
            box.innerHTML = `<div class="px-3 py-2 rounded-lg bg-slate-100 text-xs text-slate-700">Selected file: <strong>${file.name}</strong></div>`;
        }
    }

    function showAlreadyPurchasedSwal(planName) {
        window.showToast(
            'warning',
            'প্যাকেজটি অলরেডি কেনা হয়েছে!',
            `${planName} প্যাকেজটি বর্তমানে অ্যাক্টিভ আছে। অনুগ্রহ করে নতুন কোনো প্যাকেজ কিনুন।`,
            5000
        );
    }

    function confirmWalletBuySwal(e, form, planName, priceFormatted) {
        e.preventDefault();
        window.showConfirmDialog({
            title: `Buy ${planName}?`,
            message: `আপনার ওয়ালেট ব্যালেন্স থেকে ৳${priceFormatted} কেটে নিয়ে ${planName} প্যাকেজটি সাথে সাথে অ্যাক্টিভ করা হবে।`,
            confirmText: 'হ্যাঁ, কিনুন (Confirm)',
            cancelText: 'বাতিল (Cancel)',
            onConfirm: function () {
                form.submit();
            }
        });
        return false;
    }

    @if(old('subscription_plan_id') || $selectedPlanId)
        @php
            $preId = old('subscription_plan_id', $selectedPlanId);
            $prePlan = $plans->firstWhere('id', (int) $preId);
        @endphp
        @if($prePlan && (float) auth()->user()->wallet_balance < (float) $prePlan->price_bdt)
            openPurchaseModal({{ $prePlan->id }}, @js($prePlan->name), {{ (float) $prePlan->price_bdt }}, @js($prePlan->duration_label));
        @endif
    @endif
</script>
@endpush
