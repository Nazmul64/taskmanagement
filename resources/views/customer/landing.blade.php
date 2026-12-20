@extends('customer.layouts.app')

@section('title', 'Home')

@section('content')
    <!-- Clean Image-Only Slider (Zero Text Overlay) -->
    @if(isset($sliders) && $sliders->isNotEmpty())
        <section class="relative overflow-hidden rounded-3xl shadow-lg border border-slate-200 bg-slate-900">
            <div id="heroSliderTrack" class="flex transition-transform duration-500 ease-out">
                @foreach($sliders as $slide)
                    <div class="w-full shrink-0">
                        @if($slide->link_url)
                            <a href="{{ $slide->link_url }}" target="_blank" rel="noopener" class="block">
                                <img src="{{ $slide->image_url }}" alt="" class="w-full h-auto max-h-96 object-contain sm:object-cover block mx-auto">
                            </a>
                        @else
                            <img src="{{ $slide->image_url }}" alt="" class="w-full h-auto max-h-96 object-contain sm:object-cover block mx-auto">
                        @endif
                    </div>
                @endforeach
            </div>

            @if($sliders->count() > 1)
                <button type="button" onclick="moveHeroSlide(-1)" aria-label="Previous"
                        class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-slate-900/45 hover:bg-slate-900/75 text-white flex items-center justify-center text-xl transition">
                    ‹
                </button>
                <button type="button" onclick="moveHeroSlide(1)" aria-label="Next"
                        class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-slate-900/45 hover:bg-slate-900/75 text-white flex items-center justify-center text-xl transition">
                    ›
                </button>
                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-2">
                    @foreach($sliders as $idx => $s)
                        <button type="button" onclick="goHeroSlide({{ $idx }})" class="heroDot h-2.5 rounded-full transition-all {{ $idx === 0 ? 'w-7 bg-emerald-400' : 'w-2.5 bg-white/60' }}"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <!-- How It Works (Desktop Only — Hidden on Mobile Devices) -->
    <section class="hidden md:block space-y-4">
        <div class="text-center max-w-2xl mx-auto">
            <h2 class="text-2xl font-extrabold text-slate-900">How It Works</h2>
            <p class="text-sm text-slate-500 mt-1">Simple, fast & synced across Website and Mobile App.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 hover:border-emerald-300 hover:shadow-md p-5 shadow-sm transition">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white font-extrabold flex items-center justify-center mb-3 shadow-sm">1</div>
                <h3 class="font-bold text-slate-900">Register & Login</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Create an account with your country and currency. Use the same login on Web & App.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 hover:border-sky-300 hover:shadow-md p-5 shadow-sm transition">
                <div class="w-10 h-10 rounded-xl bg-sky-600 text-white font-extrabold flex items-center justify-center mb-3 shadow-sm">2</div>
                <h3 class="font-bold text-slate-900">Buy Subscription Package</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Choose any active package and activate instantly from your wallet or deposit request.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 hover:border-amber-300 hover:shadow-md p-5 shadow-sm transition">
                <div class="w-10 h-10 rounded-xl bg-amber-500 text-white font-extrabold flex items-center justify-center mb-3 shadow-sm">3</div>
                <h3 class="font-bold text-slate-900">Complete Tasks & Upload Proof</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Follow task instructions, finish the timer if required, and upload your screenshot.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 hover:border-teal-300 hover:shadow-md p-5 shadow-sm transition">
                <div class="w-10 h-10 rounded-xl bg-teal-600 text-white font-extrabold flex items-center justify-center mb-3 shadow-sm">4</div>
                <h3 class="font-bold text-slate-900">Admin Review & Wallet Credit</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">Once approved, rewards are instantly credited to your wallet balance.</p>
            </div>
        </div>
    </section>

    <!-- Dynamic Subscription Packages -->
    <section id="packages" class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div>
                <h2 class="text-[17px] sm:text-2xl font-bold text-slate-900 whitespace-nowrap tracking-tight">Available Subscription Packages</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">All packages are dynamically synced with the platform.</p>
            </div>
            @auth
                <a href="{{ route('customer.subscriptions.index') }}" class="text-sm font-bold text-emerald-600 hover:text-emerald-700">
                    Manage My Subscription →
                </a>
            @endauth
        </div>

        @if($plans->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                No active subscription packages are available right now. Please check back later.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($plans as $plan)
                    <div class="bg-white rounded-2xl border border-slate-200 hover:border-emerald-300 shadow-sm hover:shadow-lg transition flex flex-col overflow-hidden">
                        @if($plan->image_url)
                            <div class="w-full bg-slate-50 border-b border-slate-100">
                                <img src="{{ $plan->image_url }}" loading="lazy" alt="{{ $plan->name }}" class="w-full h-auto object-contain block">
                            </div>
                        @endif
                        <div class="p-6 flex-1 flex flex-col">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h3>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold shrink-0">
                                    {{ $plan->duration_label }}
                                </span>
                            </div>

                            <div class="mt-3 flex items-baseline gap-1">
                                <span class="text-3xl font-extrabold text-slate-900">
                                    @auth
                                        {{ auth()->user()->formatMoney((float) $plan->price_bdt) }}
                                    @else
                                        ৳{{ number_format((float) $plan->price_bdt, 2) }}
                                    @endauth
                                </span>
                                <span class="text-xs text-slate-500">/ {{ $plan->duration_label }}</span>
                            </div>

                            @if((float) $plan->profit_percentage > 0)
                                <div class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs">
                                    <div class="flex items-center justify-between text-emerald-800 font-semibold">
                                        <span>Extra Profit ({{ rtrim(rtrim(number_format((float) $plan->profit_percentage, 2), '0'), '.') }}%)</span>
                                        <span>+৳{{ number_format($plan->profit_amount, 2) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-teal-900 font-bold mt-1">
                                        <span>Total Return</span>
                                        <span>৳{{ number_format($plan->total_return_amount, 2) }}</span>
                                    </div>
                                </div>
                            @endif

                            @if($plan->description)
                                <p class="mt-3 text-sm text-slate-600">{{ $plan->description }}</p>
                            @endif

                            <ul class="mt-4 space-y-2 text-sm text-slate-700 border-t border-slate-100 pt-4">
                                <li class="flex items-center justify-between">
                                    <span class="text-slate-500">Daily Task Limit</span>
                                    <span class="font-semibold">{{ $plan->daily_task_limit }} tasks/day</span>
                                </li>
                                @if($plan->total_task_limit)
                                    <li class="flex items-center justify-between">
                                        <span class="text-slate-500">Total Task Limit</span>
                                        <span class="font-semibold">{{ $plan->total_task_limit }} tasks</span>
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

                            <div class="mt-6 pt-4 border-t border-slate-100">
                                @auth
                                    <a href="{{ route('customer.subscriptions.index', ['plan' => $plan->id]) }}"
                                       class="block w-full text-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-sm font-bold hover:from-emerald-700 hover:to-teal-700 shadow-sm transition">
                                        Select Package
                                    </a>
                                @else
                                    <a href="{{ route('register') }}"
                                       class="block w-full text-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-sm font-bold hover:from-emerald-700 hover:to-teal-700 shadow-sm transition">
                                        Register to Purchase
                                    </a>
                                @endauth
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
(function () {
    const track = document.getElementById('heroSliderTrack');
    const dots = document.querySelectorAll('.heroDot');
    if (!track || track.children.length <= 1) return;

    let current = 0;
    const total = track.children.length;

    function update() {
        track.style.transform = `translateX(-${current * 100}%)`;
        dots.forEach((d, idx) => {
            if (idx === current) {
                d.classList.remove('w-2.5', 'bg-white/60');
                d.classList.add('w-7', 'bg-emerald-400');
            } else {
                d.classList.remove('w-7', 'bg-emerald-400');
                d.classList.add('w-2.5', 'bg-white/60');
            }
        });
    }

    window.moveHeroSlide = function (step) {
        current = (current + step + total) % total;
        update();
    };
    window.goHeroSlide = function (idx) {
        current = idx;
        update();
    };

    setInterval(() => {
        current = (current + 1) % total;
        update();
    }, 4500);
})();
</script>
@endpush
