@extends('customer.layouts.app')

@section('title', 'Post New Job')

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Create New Job — MicroJob</h1>
                <p class="text-sm text-slate-500">Post a job for freelancers using your wallet balance (Active/Pending: {{ $activeJobsCount }} / {{ $user->client_max_active_jobs ?: 5 }}).</p>
            </div>
            <div class="text-xs font-semibold px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
                Wallet Balance: ৳{{ number_format((float) $user->wallet_balance, 2) }}
            </div>
        </div>

        <!-- 4-Step Progress Bar -->
        <div class="grid grid-cols-4 gap-2 text-xs font-semibold">
            @foreach([1 => '1. Location', 2 => '2. Category', 3 => '3. Job Details', 4 => '4. Budget & Publish'] as $num => $lbl)
                <button type="button" onclick="goStep({{ $num }})" id="stepTab{{ $num }}"
                        class="py-2.5 px-3 rounded-xl border text-center transition {{ $num === 1 ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200' }}">
                    {{ $lbl }}
                </button>
            @endforeach
        </div>

        <form method="POST" action="{{ route('customer.client.jobs.store') }}" id="postJobForm" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
            @csrf

            <!-- STEP 1: Location Targeting -->
            <div id="step1" class="space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Location Targeting</h2>
                    <p class="text-xs text-slate-500">Choose where you want to target workers for this job.</p>
                </div>

                <input type="hidden" name="location_type" id="locationTypeInput" value="{{ old('location_type', 'international') }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <button type="button" id="locBtnIntl" onclick="setLocationType('international')"
                            class="p-5 rounded-xl border-2 border-emerald-500 bg-emerald-50/40 text-center transition">
                        <div class="font-bold text-slate-900">🌐 International</div>
                        <div class="text-xs text-slate-500 mt-1">Available to all countries</div>
                    </button>
                    <button type="button" id="locBtnSpec" onclick="setLocationType('specific')"
                            class="p-5 rounded-xl border-2 border-slate-200 bg-white text-center transition">
                        <div class="font-bold text-slate-900">📍 Specific Countries</div>
                        <div class="text-xs text-slate-500 mt-1">Select specific zones/countries</div>
                    </button>
                </div>

                <div id="specificCountriesBox" class="hidden space-y-4 pt-2">
                    <div id="selectedCountriesBanner" class="rounded-xl bg-slate-100 border border-slate-200 px-4 py-2.5 text-xs text-slate-600">
                        No country is selected
                    </div>

                    @foreach($countryZones as $zone => $countries)
                        <div class="border border-slate-200 rounded-xl p-4 space-y-3">
                            <label class="inline-flex items-center gap-2 font-bold text-sm text-slate-800 cursor-pointer">
                                <input type="checkbox" onchange="toggleZone(this, '{{ \Illuminate\Support\Str::slug($zone) }}')" class="rounded border-slate-300">
                                <span>{{ $zone }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-xs font-medium text-slate-500">{{ count($countries) }} countries</span>
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2">
                                @foreach($countries as $country)
                                    <label class="country-pill flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 hover:border-emerald-400 cursor-pointer transition">
                                        <input type="checkbox" name="target_countries[]" value="{{ $country }}" onchange="refreshSelectedCountries()" class="country-cb zone-{{ \Illuminate\Support\Str::slug($zone) }} rounded border-slate-300">
                                        <span class="truncate">{{ $country }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-end pt-2">
                    <button type="button" onclick="goStep(2)" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Next →</button>
                </div>
            </div>

            <!-- STEP 2: Category & Subcategory Selection -->
            <div id="step2" class="hidden space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Category Selection</h2>
                    <p class="text-xs text-slate-500">Choose a category and subcategory for your job.</p>
                </div>

                <input type="hidden" name="task_category_id" id="selectedCategoryId" value="{{ old('task_category_id', $categories->first()?->id) }}" required>
                <input type="hidden" name="subcategory_name" id="selectedSubcategoryName" value="{{ old('subcategory_name') }}">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="border border-slate-200 rounded-xl p-3 max-h-80 overflow-y-auto space-y-2">
                        <div class="text-xs font-bold text-slate-500 px-1">Category</div>
                        @foreach($categories as $cat)
                            @php $subs = $cat->subcategories ?? []; @endphp
                            <button type="button"
                                    onclick='selectCategory({{ $cat->id }}, @json($cat->name), @json($subs), this)'
                                    class="cat-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-lg border border-slate-200 text-left text-sm hover:border-emerald-400 transition">
                                <span class="font-medium text-slate-800">{{ $cat->name }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-xs">{{ count($subs) }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="border border-slate-200 rounded-xl p-3 max-h-80 overflow-y-auto space-y-2">
                        <div class="text-xs font-bold text-slate-500 px-1">Subcategory</div>
                        <div id="subcategoryList" class="space-y-2 text-sm text-slate-400 p-4 text-center">
                            ← Select a category first
                        </div>
                    </div>
                </div>

                <div id="categorySummaryBar" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-semibold text-emerald-800"></div>

                <div class="flex justify-between pt-2">
                    <button type="button" onclick="goStep(1)" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold">← Previous</button>
                    <button type="button" onclick="goStep(3)" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Next →</button>
                </div>
            </div>

            <!-- STEP 3: Job Details & Proof Requirements -->
            <div id="step3" class="hidden space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Job Details & Proof Requirements</h2>
                    <p class="text-xs text-slate-500">Provide clear instructions and define up to 5 proof slots.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Job Title *</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Subscribe to My YouTube Channel & Watch 3 Min Video"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Target URL (Website / YouTube / Facebook Link)</label>
                    <input type="url" name="reference_url" value="{{ old('reference_url') }}" placeholder="https://..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Description *</label>
                    <textarea name="description" rows="3" required placeholder="Describe what the job is about..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Step-by-Step Instructions *</label>
                    <textarea name="instructions" rows="3" required placeholder="1. Visit the link&#10;2. Complete action&#10;3. Upload screenshot proof"
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">{{ old('instructions') }}</textarea>
                </div>

                <!-- Dynamic Proof Slots (up to 5) -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-sm font-semibold text-slate-800">Proof Requirements *</label>
                        <button type="button" onclick="addProofSlot()" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">+ Add Proof Slot (Max 5)</button>
                    </div>
                    <div id="proofSlotsContainer" class="space-y-2">
                        <div class="flex gap-2 items-center bg-slate-50 p-3 rounded-xl border border-slate-200">
                            <select name="proof_types[]" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                <option value="screenshot">Screenshot</option>
                                <option value="text">Text Proof</option>
                            </select>
                            <input type="text" name="proof_labels[]" value="Homepage / Completion screenshot" placeholder="Label (e.g., 'Before screenshot', 'Profile URL')"
                                   class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        </div>
                    </div>
                </div>

                <div class="flex justify-between pt-2">
                    <button type="button" onclick="goStep(2)" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold">← Previous</button>
                    <button type="button" onclick="goStep(4)" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Next →</button>
                </div>
            </div>

            <!-- STEP 4: Budget & Publish -->
            <div id="step4" class="hidden space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Budget & Publish</h2>
                    <p class="text-xs text-slate-500">Total budget is locked from your wallet until Admin approves & publishes your job.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Workers Needed *</label>
                        <input type="number" min="1" max="10000" id="workerLimitInput" name="worker_limit" value="{{ old('worker_limit', 10) }}" oninput="updateBudgetCalc()" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Reward per Worker (BDT) *</label>
                        <input type="number" step="0.01" min="1" id="rewardPerWorkerInput" name="reward_amount" value="{{ old('reward_amount', 10) }}" oninput="updateBudgetCalc()" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Stay / Watch Timer (Seconds)</label>
                        <input type="number" min="0" max="3600" name="required_stay_seconds" value="{{ old('required_stay_seconds', 0) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>

                <div class="rounded-2xl bg-slate-900 text-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="text-xs text-slate-400">Total Job Budget (Deducted from Wallet)</div>
                        <div id="totalBudgetDisplay" class="text-3xl font-extrabold text-emerald-400 mt-1">৳100.00</div>
                    </div>
                    <div class="text-xs text-slate-300 space-y-1">
                        <div>Your Wallet Balance: <strong class="text-white">৳{{ number_format((float) $user->wallet_balance, 2) }}</strong></div>
                        <div id="budgetStatusMsg" class="font-semibold text-emerald-300">✓ Sufficient balance</div>
                    </div>
                </div>

                <div class="flex justify-between pt-2">
                    <button type="button" onclick="goStep(3)" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold">← Previous</button>
                    <button type="submit" id="publishJobBtn" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 text-white text-sm font-extrabold shadow-sm">
                        Publish Job (Submit for Admin Approval)
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
const userWallet = {{ (float) $user->wallet_balance }};

function goStep(step) {
    for (let i = 1; i <= 4; i++) {
        document.getElementById('step' + i).classList.toggle('hidden', i !== step);
        const tab = document.getElementById('stepTab' + i);
        tab.className = i === step
            ? 'py-2.5 px-3 rounded-xl border text-center transition bg-emerald-600 text-white border-emerald-600'
            : 'py-2.5 px-3 rounded-xl border text-center transition bg-white text-slate-600 border-slate-200';
    }
    if (step === 4) updateBudgetCalc();
}

function setLocationType(type) {
    document.getElementById('locationTypeInput').value = type;
    document.getElementById('specificCountriesBox').classList.toggle('hidden', type !== 'specific');
    document.getElementById('locBtnIntl').className = type === 'international'
        ? 'p-5 rounded-xl border-2 border-emerald-500 bg-emerald-50/40 text-center transition'
        : 'p-5 rounded-xl border-2 border-slate-200 bg-white text-center transition';
    document.getElementById('locBtnSpec').className = type === 'specific'
        ? 'p-5 rounded-xl border-2 border-emerald-500 bg-emerald-50/40 text-center transition'
        : 'p-5 rounded-xl border-2 border-slate-200 bg-white text-center transition';
}

function toggleZone(master, slug) {
    document.querySelectorAll('.zone-' + slug).forEach(cb => cb.checked = master.checked);
    refreshSelectedCountries();
}

function refreshSelectedCountries() {
    const selected = Array.from(document.querySelectorAll('.country-cb:checked')).map(cb => cb.value);
    const banner = document.getElementById('selectedCountriesBanner');
    if (!banner) return;
    if (selected.length === 0) {
        banner.textContent = 'No country is selected';
        banner.className = 'rounded-xl bg-slate-100 border border-slate-200 px-4 py-2.5 text-xs text-slate-600';
    } else {
        const preview = selected.slice(0, 8).join(', ') + (selected.length > 8 ? ` +${selected.length - 8} more` : '');
        banner.textContent = `✓ ${selected.length} countries selected: ${preview}`;
        banner.className = 'rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-xs font-semibold text-emerald-800';
    }
}

let chosenCatName = '';
function selectCategory(id, name, subs, btn) {
    document.getElementById('selectedCategoryId').value = id;
    chosenCatName = name;
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('border-emerald-500', 'bg-emerald-50'));
    btn.classList.add('border-emerald-500', 'bg-emerald-50');

    const list = document.getElementById('subcategoryList');
    if (!subs || subs.length === 0) {
        list.innerHTML = '<div class="p-4 text-xs text-slate-400">No subcategories — you can continue directly.</div>';
        document.getElementById('selectedSubcategoryName').value = '';
        showCatSummary(name, '');
        return;
    }

    list.innerHTML = '';
    subs.forEach((s, idx) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'sub-btn w-full text-left px-3.5 py-2.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-800 hover:border-emerald-400 transition';
        b.textContent = s;
        b.onclick = () => {
            document.getElementById('selectedSubcategoryName').value = s;
            document.querySelectorAll('.sub-btn').forEach(x => x.classList.remove('border-emerald-500', 'bg-emerald-50'));
            b.classList.add('border-emerald-500', 'bg-emerald-50');
            showCatSummary(name, s);
        };
        list.appendChild(b);
        if (idx === 0) b.click();
    });
}

function showCatSummary(cat, sub) {
    const bar = document.getElementById('categorySummaryBar');
    bar.classList.remove('hidden');
    bar.textContent = sub ? `✓ Selected: ${cat} › ${sub}` : `✓ Selected: ${cat}`;
}

function addProofSlot() {
    const box = document.getElementById('proofSlotsContainer');
    if (box.children.length >= 5) return;
    const row = document.createElement('div');
    row.className = 'flex gap-2 items-center bg-slate-50 p-3 rounded-xl border border-slate-200';
    row.innerHTML = `
        <select name="proof_types[]" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
            <option value="screenshot">Screenshot</option>
            <option value="text">Text Proof</option>
        </select>
        <input type="text" name="proof_labels[]" placeholder="Proof label (e.g., After screenshot)" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 font-bold px-2">&times;</button>
    `;
    box.appendChild(row);
}

function updateBudgetCalc() {
    const w = parseInt(document.getElementById('workerLimitInput')?.value || 0, 10) || 0;
    const r = parseFloat(document.getElementById('rewardPerWorkerInput')?.value || 0) || 0;
    const total = w * r;
    document.getElementById('totalBudgetDisplay').textContent = '৳' + total.toFixed(2);
    const msg = document.getElementById('budgetStatusMsg');
    const btn = document.getElementById('publishJobBtn');
    if (total > userWallet) {
        msg.textContent = '✗ Insufficient wallet balance. Please deposit money first.';
        msg.className = 'font-semibold text-rose-400';
        btn.disabled = true;
    } else {
        msg.textContent = '✓ Sufficient wallet balance';
        msg.className = 'font-semibold text-emerald-300';
        btn.disabled = false;
    }
}
updateBudgetCalc();
</script>
@endpush
