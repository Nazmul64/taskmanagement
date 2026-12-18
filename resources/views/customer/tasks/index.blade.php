@extends('customer.layouts.app')

@section('title', 'Available Jobs')

@section('content')
    @php
        $activeFilterCount = ($selectedCategoryId ? 1 : 0) + ($selectedLocation !== 'anywhere' && $selectedLocation !== '' ? 1 : 0);
        $selectedCategoryObj = $categories->firstWhere('id', $selectedCategoryId);
    @endphp

    <!-- Top Header + Summary KPIs (Exact MicroJob Style) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">🧭 Opportunities</div>
            <h1 class="text-2xl font-bold text-slate-900 mt-0.5">Available jobs</h1>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="bg-white border border-slate-200 rounded-xl px-4 py-2.5 flex items-center gap-3 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">💼</div>
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Available Jobs</div>
                    <div class="text-lg font-extrabold text-emerald-600 leading-tight">{{ $tasks->total() }}</div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl px-4 py-2.5 flex items-center gap-3 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center font-bold">⚡</div>
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                        {{ $slotSummary['has_active_subscription'] ? 'Slots Left Today' : 'Free Trial Left' }}
                    </div>
                    <div class="text-lg font-extrabold text-slate-900 leading-tight">
                        {{ $slotSummary['remaining_today'] }}/{{ $slotSummary['daily_limit'] }}
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl px-4 py-2.5 flex items-center gap-3 shadow-sm">
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">🎛️</div>
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Filters Active</div>
                    <div class="text-sm font-bold text-slate-900 leading-tight">
                        {{ $activeFilterCount > 0 ? $activeFilterCount.' Active' : 'None' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Free Trial / Limit Banners -->
    @if(!$slotSummary['has_active_subscription'])
        @if($slotSummary['free_trial_remaining'] > 0)
            <div class="bg-indigo-50 border border-indigo-200 rounded-xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-indigo-900">
                <span><strong>Free Trial Mode:</strong> You have <strong>{{ $slotSummary['free_trial_remaining'] }} of {{ $slotSummary['free_trial_limit'] }}</strong> free tasks left. Earnings are added to your wallet; buy a package to unlock withdrawals.</span>
                <a href="{{ route('customer.subscriptions.index') }}" class="font-bold text-indigo-700 underline shrink-0">Upgrade Package →</a>
            </div>
        @else
            <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-amber-900">
                <span><strong>Free Trial Used (3/3):</strong> Purchase a subscription package to continue completing jobs and withdraw your earnings.</span>
                <a href="{{ route('customer.subscriptions.index') }}" class="px-3.5 py-1.5 rounded-lg bg-amber-600 text-white font-bold shrink-0">Buy Package →</a>
            </div>
        @endif
    @endif

    <!-- Searchable Category & Location Filter Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-3 relative z-20">
        <!-- Category Searchable Dropdown -->
        <div class="relative">
            <button type="button" onclick="toggleDropdown('catDropdown')"
                    class="w-full flex items-center justify-between px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 hover:border-emerald-400 transition">
                <span class="truncate">▽ {{ $selectedCategoryObj ? $selectedCategoryObj->name : 'All Categories' }}</span>
                <span class="text-slate-400 text-xs">▾</span>
            </button>

            <div id="catDropdown" class="hidden absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl z-30 overflow-hidden">
                <div class="p-2 border-b border-slate-100">
                    <input type="text" placeholder="Search categories..." oninput="filterDropdownItems('catItem', this.value)"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div class="max-h-72 overflow-y-auto divide-y divide-slate-50 text-xs">
                    <a href="{{ route('customer.tasks.index', ['location' => $selectedLocation]) }}"
                       class="catItem flex items-center justify-between px-4 py-2.5 hover:bg-emerald-50 {{ !$selectedCategoryId ? 'bg-emerald-50 font-bold text-emerald-700' : 'text-slate-700' }}">
                        <span>All Categories</span>
                        @if(!$selectedCategoryId) <span>✓</span> @endif
                    </a>
                    @foreach($categories as $cat)
                        <a href="{{ route('customer.tasks.index', ['category_id' => $cat->id, 'location' => $selectedLocation]) }}"
                           class="catItem flex items-center justify-between px-4 py-2.5 hover:bg-emerald-50 {{ $selectedCategoryId === $cat->id ? 'bg-emerald-50 font-bold text-emerald-700' : 'text-slate-700' }}">
                            <span>{{ $cat->name }}</span>
                            @if($selectedCategoryId === $cat->id) <span>✓</span> @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Location Searchable Dropdown (Anywhere / International / All 12 Zones & 196 Countries) -->
        <div class="relative">
            <button type="button" onclick="toggleDropdown('locDropdown')"
                    class="w-full flex items-center justify-between px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 hover:border-emerald-400 transition">
                <span class="truncate">📍 {{ $selectedLocation === 'anywhere' ? 'Anywhere' : ($selectedLocation === 'international' ? 'International' : $selectedLocation) }}</span>
                <span class="text-slate-400 text-xs">▾</span>
            </button>

            <div id="locDropdown" class="hidden absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl z-30 overflow-hidden">
                <div class="p-2 border-b border-slate-100">
                    <input type="text" placeholder="Search countries..." oninput="filterDropdownItems('locItem', this.value)"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-400">
                </div>
                <div class="max-h-72 overflow-y-auto text-xs p-2 space-y-1">
                    <a href="{{ route('customer.tasks.index', array_filter(['category_id' => $selectedCategoryId, 'location' => 'anywhere'])) }}"
                       class="locItem flex items-center justify-between px-3 py-2 rounded-lg hover:bg-emerald-50 {{ $selectedLocation === 'anywhere' ? 'bg-emerald-50 font-bold text-emerald-700' : 'text-slate-700' }}">
                        <span>Anywhere</span>
                        @if($selectedLocation === 'anywhere') <span>✓</span> @endif
                    </a>
                    <a href="{{ route('customer.tasks.index', array_filter(['category_id' => $selectedCategoryId, 'location' => 'international'])) }}"
                       class="locItem flex items-center justify-between px-3 py-2 rounded-lg hover:bg-emerald-50 {{ $selectedLocation === 'international' ? 'bg-emerald-50 font-bold text-emerald-700' : 'text-slate-700' }}">
                        <span>🌐 International</span>
                        @if($selectedLocation === 'international') <span>✓</span> @endif
                    </a>

                    @foreach($countryZones as $zone => $countries)
                        <div class="pt-2 px-2 text-[11px] font-bold text-slate-500 uppercase">{{ $zone }} ({{ count($countries) }})</div>
                        @foreach($countries as $country)
                            <a href="{{ route('customer.tasks.index', array_filter(['category_id' => $selectedCategoryId, 'location' => $country])) }}"
                               class="locItem flex items-center justify-between pl-5 pr-3 py-1.5 rounded-lg hover:bg-emerald-50 {{ $selectedLocation === $country ? 'bg-emerald-50 font-bold text-emerald-700' : 'text-slate-700' }}">
                                <span>{{ $country }}</span>
                                @if($selectedLocation === $country) <span>✓</span> @endif
                            </a>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Latest Jobs Row-List (MicroJob Style) -->
    <div class="space-y-2">
        <div class="flex items-center justify-between text-xs text-slate-500 px-1">
            <span class="font-semibold">Latest Jobs</span>
            @if($activeFilterCount > 0)
                <a href="{{ route('customer.tasks.index') }}" class="text-rose-600 font-semibold hover:underline">Clear Filters ✕</a>
            @endif
        </div>

        @if($slotSummary['is_cooldown_locked'] ?? false)
            <div class="bg-gradient-to-br from-slate-900 to-indigo-950 text-white rounded-2xl p-8 md:p-10 text-center shadow-lg border border-indigo-800/60 space-y-4">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-indigo-500/20 border border-indigo-400/30 flex items-center justify-center text-3xl">🔒</div>
                <div class="space-y-1">
                    <div class="text-xs font-bold uppercase tracking-widest text-indigo-300">Daily Task Quota Completed</div>
                    <h2 class="text-xl md:text-2xl font-extrabold">
                        You completed all {{ $slotSummary['daily_limit'] }}/{{ $slotSummary['daily_limit'] }} tasks for this cycle!
                    </h2>
                    <p class="text-sm text-slate-300 max-w-xl mx-auto">
                        No more tasks are available right now. Your next batch of {{ $slotSummary['daily_limit'] }} tasks will automatically unlock after the {{ $slotSummary['reset_hours'] }}-hour cooldown period.
                    </p>
                </div>

                <div class="inline-flex flex-col items-center bg-white/10 border border-white/15 rounded-2xl px-8 py-4 backdrop-blur">
                    <span class="text-[11px] uppercase tracking-wider text-indigo-200 font-semibold">Next Tasks Unlock In</span>
                    <div id="cooldownCountdown" data-seconds="{{ (int) ($slotSummary['unlock_in_seconds'] ?? 0) }}" class="text-3xl md:text-4xl font-mono font-extrabold text-emerald-300 tracking-wider mt-1">
                        --:--:--
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('customer.submissions.index') }}" class="px-5 py-2.5 rounded-xl bg-white text-slate-900 text-xs font-bold hover:bg-slate-100 transition">View My Submissions</a>
                    <a href="{{ route('customer.wallet.index') }}" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-500 transition">Check My Wallet</a>
                </div>
            </div>
        @elseif(!$slotSummary['has_active_subscription'] && ($slotSummary['free_trial_remaining'] ?? 0) <= 0)
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-8 md:p-10 text-center space-y-3">
                <div class="text-3xl">📦</div>
                <h2 class="text-xl font-extrabold text-amber-950">Subscription Package Required</h2>
                <p class="text-sm text-amber-900 max-w-lg mx-auto">
                    Your 3 free trial tasks are used. Purchase a subscription package to unlock your daily tasks and withdraw your wallet balance.
                </p>
                <div class="pt-2">
                    <a href="{{ route('customer.subscriptions.index') }}" class="inline-flex items-center px-6 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-700 transition">
                        Buy Subscription Package →
                    </a>
                </div>
            </div>
        @elseif($tasks->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center text-sm text-slate-500">
                No active jobs match your filter right now.
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm divide-y divide-slate-100 overflow-hidden">
                @foreach($tasks as $idx => $task)
                    @php
                        $poster = $task->client ?? $task->creator;
                        $limit = $task->worker_limit ?? $task->max_submissions ?? 100;
                        $done = (int) ($task->active_submissions_count ?? 0);
                        $left = max(0, (int) $limit - $done);
                        $pct = $limit > 0 ? min(100, round(($done / $limit) * 100)) : 0;
                        $isFeatured = $idx < 3 && $tasks->currentPage() === 1;
                        $timeLeft = $task->expiration_date ? max(1, (int) now()->diffInDays($task->expiration_date, false)).' days' : 'Open';
                        $locLabel = $task->location_type === 'specific' && !empty($task->target_countries)
                            ? implode(', ', array_slice($task->target_countries, 0, 2)).(count($task->target_countries) > 2 ? ' +'.(count($task->target_countries) - 2) : '')
                            : 'International';
                    @endphp
                    <a href="{{ route('customer.tasks.show', $task) }}"
                       class="block px-5 py-4 transition {{ $isFeatured ? 'bg-emerald-50/60 hover:bg-emerald-50' : 'hover:bg-slate-50' }}">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-center">
                            <!-- Title & Category / Subcategory -->
                            <div class="lg:col-span-5 min-w-0">
                                <div class="flex items-center gap-2">
                                    @if($isFeatured)
                                        <span class="w-5 h-5 rounded bg-emerald-600 text-white text-[10px] font-bold flex items-center justify-center shrink-0">⚡</span>
                                    @endif
                                    <span class="font-bold text-sm text-slate-900 truncate">{{ $task->title }}</span>
                                    @if($task->submitted_today)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold shrink-0">✓ Done</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 mt-1 truncate">
                                    📁 {{ $task->category?->name ?? 'General' }} {{ $task->subcategory_name ? '/ '.$task->subcategory_name : '' }}
                                    @if($task->required_stay_seconds > 0)
                                        • ⏱ {{ $task->required_stay_seconds }}s
                                    @endif
                                </div>
                            </div>

                            <!-- Poster Avatar & Name -->
                            <div class="lg:col-span-2 flex items-center gap-2">
                                @if($poster?->avatar_url)
                                    <img src="{{ $poster->avatar_url }}" class="w-7 h-7 rounded-full object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-7 h-7 rounded-full bg-indigo-100 text-indigo-700 font-bold text-[11px] flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($poster?->name ?? 'A', 0, 1)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-slate-800 truncate">{{ $poster?->name ?? 'Admin' }}</div>
                                    <div class="text-[10px] text-amber-600 font-semibold">★ {{ $task->posted_by_role === 'client' ? 'Client' : 'Verified' }}</div>
                                </div>
                            </div>

                            <!-- Payment -->
                            <div class="lg:col-span-1 text-left lg:text-center">
                                <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Payment</div>
                                <div class="text-sm font-extrabold text-emerald-600">৳{{ number_format((float) $task->dynamic_reward, 2) }}</div>
                                <div class="text-[10px] text-slate-400">per task</div>
                            </div>

                            <!-- Time Left -->
                            <div class="lg:col-span-1 text-left lg:text-center">
                                <div class="text-[10px] text-slate-400">Time Left</div>
                                <div class="text-xs font-bold text-slate-700">{{ $timeLeft }}</div>
                            </div>

                            <!-- Location & Progress Bar -->
                            <div class="lg:col-span-3 space-y-1.5">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="text-slate-500 truncate max-w-[140px]">📍 {{ $locLabel }}</span>
                                    <span class="font-bold text-slate-700">{{ $left }} left</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] text-slate-400 font-mono shrink-0">{{ $done }}/{{ $limit }}</span>
                                    <div class="flex-1 h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                        <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="pt-2">{{ $tasks->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
function toggleDropdown(id) {
    ['catDropdown', 'locDropdown'].forEach(d => {
        if (d !== id) document.getElementById(d)?.classList.add('hidden');
    });
    document.getElementById(id)?.classList.toggle('hidden');
}

function filterDropdownItems(cls, query) {
    const q = query.toLowerCase().trim();
    document.querySelectorAll('.' + cls).forEach(el => {
        el.style.display = el.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('#catDropdown') && !e.target.closest('#locDropdown') && !e.target.closest('button[onclick^="toggleDropdown"]')) {
        document.getElementById('catDropdown')?.classList.add('hidden');
        document.getElementById('locDropdown')?.classList.add('hidden');
    }
});

(function () {
    const el = document.getElementById('cooldownCountdown');
    if (!el) return;
    let remaining = parseInt(el.dataset.seconds || '0', 10);
    function render() {
        if (remaining <= 0) {
            el.textContent = '00:00:00';
            setTimeout(() => window.location.reload(), 1500);
            return;
        }
        const h = Math.floor(remaining / 3600);
        const m = Math.floor((remaining % 3600) / 60);
        const s = remaining % 60;
        el.textContent = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        remaining--;
        setTimeout(render, 1000);
    }
    render();
})();
</script>
@endpush
