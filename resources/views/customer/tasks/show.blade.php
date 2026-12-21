@extends('customer.layouts.app')

@section('title', $task->title)

@section('content')
    @php
        $requiresFile = in_array($task->required_evidence_type, ['screenshot', 'pdf', 'screenshot_or_pdf'], true);
        $acceptAttr = match($task->required_evidence_type) {
            'screenshot' => '.jpg,.jpeg,.png,.webp',
            'pdf' => '.pdf',
            default => '.jpg,.jpeg,.png,.webp,.pdf',
        };
        $canClaimSlot = $slotSummary['has_active_subscription'] || $slotSummary['free_trial_remaining'] > 0;
        $needsActionStart = $task->required_stay_seconds > 0
            || (in_array($detectedPlatform, ['facebook', 'youtube'], true) && !empty($task->reference_url));
        $actionOpened = $allocation && $allocation->action_opened_at !== null;
        $remainingSeconds = $task->required_stay_seconds > 0
            ? ($allocation && $allocation->started_at ? max(0, $task->required_stay_seconds - $elapsedSeconds) : $task->required_stay_seconds)
            : 0;
        $timerStarted = $allocation && $allocation->started_at !== null;
        $needsAdClick = (bool) $task->requires_ad_click;
        $adClicked = $allocation && $allocation->ad_clicked_at !== null;
        $timerCompleted = $task->required_stay_seconds <= 0 || ($timerStarted && $remainingSeconds <= 0);
        $canSubmitNow = $canClaimSlot
            && !$todaySubmission
            && (!$needsActionStart || $actionOpened)
            && $timerCompleted
            && (!$needsAdClick || $adClicked);

        $platformLabel = match($detectedPlatform) {
            'facebook' => 'Facebook Page Follow / Engagement',
            'youtube' => $youtubeVideoId ? 'YouTube Video Watch' : 'YouTube Channel Subscribe',
            default => 'Website Task',
        };
    @endphp

    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('customer.tasks.index') }}" class="text-sm font-semibold text-slate-600 hover:text-indigo-600">
            ← Back to Tasks
        </a>
        <span class="text-xs text-slate-500">
            {{ $slotSummary['has_active_subscription'] ? 'Slots left today:' : 'Free trial slots left:' }}
            <strong>{{ $slotSummary['remaining_today'] }} / {{ $slotSummary['daily_limit'] }}</strong>
        </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Task Info, Embedded YouTube Player & Instructions -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                @if($youtubeVideoId)
                    <div class="aspect-video w-full bg-black">
                        <iframe
                            class="w-full h-full"
                            src="https://www.youtube.com/embed/{{ $youtubeVideoId }}?rel=0"
                            title="{{ $task->title }}"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen>
                        </iframe>
                    </div>
                @elseif($task->image)
                    <img src="{{ str_starts_with($task->image, 'uploads/') ? asset($task->image) : asset('storage/'.$task->image) }}" alt="{{ $task->title }}" class="w-full max-h-64 object-cover">
                @endif

                <div class="p-6 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold">
                                    {{ $task->category?->name ?? 'General Task' }}
                                </span>
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                                    {{ $platformLabel }}
                                </span>
                                @if(!$slotSummary['has_active_subscription'])
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">
                                        Free Trial Eligible
                                    </span>
                                @endif
                            </div>
                            <h1 class="text-2xl font-bold text-slate-900 mt-2">{{ $task->title }}</h1>
                        </div>
                        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-2.5 text-right shrink-0">
                            <div class="text-[11px] font-semibold text-emerald-700 uppercase">Reward</div>
                            <div class="text-2xl font-extrabold text-emerald-600">৳{{ number_format((float) $dynamicReward, 2) }}</div>
                        </div>
                    </div>

                    @if($task->description)
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Description</h2>
                            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $task->description }}</p>
                        </div>
                    @endif

                    @if($task->instructions)
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Step-by-Step Instructions</h2>
                            <div class="text-sm text-slate-800 leading-relaxed whitespace-pre-line">{{ $task->instructions }}</div>
                        </div>
                    @endif

                    @if($task->reference_url)
                        <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-indigo-800">Target Link ({{ ucfirst($detectedPlatform) }})</div>
                                <div class="text-xs text-indigo-600 truncate mt-0.5">{{ $task->reference_url }}</div>
                            </div>
                            <a href="{{ $task->reference_url }}" target="_blank" rel="noopener noreferrer"
                               class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 shrink-0 text-center transition">
                                Open {{ ucfirst($detectedPlatform) }} Link ↗
                            </a>
                        </div>
                    @endif

                    <!-- Task Requirements Summary -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-100 text-xs">
                        <div class="bg-slate-50 rounded-xl p-3">
                            <div class="text-slate-400">Evidence Type</div>
                            <div class="font-bold text-slate-800 mt-0.5">{{ str_replace('_', ' ', ucfirst($task->required_evidence_type)) }}</div>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3">
                            <div class="text-slate-400">Verification</div>
                            <div class="font-bold text-slate-800 mt-0.5">{{ $task->verification_method === 'auto_timer' ? 'Auto Timer' : 'Detection + Admin Review' }}</div>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3">
                            <div class="text-slate-400">Watch / Stay Time</div>
                            <div class="font-bold text-slate-800 mt-0.5">
                                @if($task->required_stay_seconds >= 60)
                                    {{ floor($task->required_stay_seconds / 60) }}m {{ $task->required_stay_seconds % 60 > 0 ? ($task->required_stay_seconds % 60).'s' : '' }}
                                @elseif($task->required_stay_seconds > 0)
                                    {{ $task->required_stay_seconds }} sec
                                @else
                                    Instant
                                @endif
                            </div>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3">
                            <div class="text-slate-400">Max File Size</div>
                            <div class="font-bold text-slate-800 mt-0.5">{{ round($task->max_evidence_size_kb / 1024, 1) }} MB</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Auto-Detection + Watch Timer + Screenshot Submission Panel -->
        <div class="space-y-4">
            @if(!$canClaimSlot)
                <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 space-y-3">
                    <h2 class="font-bold text-amber-950">Free Trial Completed (3/3 Used)</h2>
                    <p class="text-sm text-amber-800">
                        You have completed your 3 free trial tasks! Purchase a subscription package to keep completing tasks and withdraw your wallet earnings.
                    </p>
                    <a href="{{ route('customer.subscriptions.index') }}"
                       class="block w-full text-center py-2.5 rounded-xl bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 transition">
                        Choose a Package →
                    </a>
                </div>
            @elseif($todaySubmission)
                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6 space-y-3">
                    <div class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                        ✓ Already Completed / Submitted
                    </div>
                    <h2 class="font-bold text-emerald-950">Submission #{{ $todaySubmission->submission_code }}</h2>
                    <p class="text-sm text-emerald-800">
                        Current Status: <strong>{{ str_replace('_', ' ', ucfirst($todaySubmission->status)) }}</strong>
                    </p>
                    @if($todaySubmission->evidences->isNotEmpty())
                        <div class="grid grid-cols-2 gap-2 pt-2">
                            @foreach($todaySubmission->evidences as $ev)
                                @if($ev->evidence_type === 'screenshot')
                                    <a href="{{ $ev->file_url }}" target="_blank">
                                        <img src="{{ $ev->file_url }}" class="w-full h-24 object-cover rounded-lg border border-emerald-200">
                                    </a>
                                @else
                                    <a href="{{ $ev->file_url }}" target="_blank" class="p-2 rounded-lg bg-white border border-emerald-200 text-xs text-indigo-600 truncate">
                                        PDF: {{ $ev->original_name }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ route('customer.submissions.index') }}"
                       class="block w-full text-center py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                        Track in My Submissions →
                    </a>
                </div>
            @else
                <!-- Step 1: Action / Watch-Time Auto-Detection -->
                @if($needsActionStart)
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-bold text-slate-900">Step 1: Action Detection</h2>
                            <span id="timerStatusBadge" class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $actionOpened && $remainingSeconds <= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                @if(!$actionOpened)
                                    Not Started
                                @elseif($remainingSeconds > 0)
                                    Tracking Timer
                                @else
                                    Verified ✓
                                @endif
                            </span>
                        </div>

                        @if(!$actionOpened)
                            <p class="text-xs text-slate-600 leading-relaxed">
                                @if($detectedPlatform === 'facebook')
                                    Click below to open the Facebook page and record your visit automatically. Then follow the page and take a screenshot.
                                @elseif($detectedPlatform === 'youtube' && $task->required_stay_seconds > 0)
                                    Click below to start the {{ $task->required_stay_seconds }}-second watch verification timer, then watch the video above (or on YouTube) and take a screenshot.
                                @elseif($detectedPlatform === 'youtube')
                                    Click below to open the YouTube channel and record your visit automatically. Then subscribe and take a screenshot.
                                @else
                                    Click below to start the {{ $task->required_stay_seconds }}-second verification timer.
                                @endif
                            </p>
                            <form method="POST" action="{{ route('customer.tasks.start', $task) }}"
                                  @if($task->reference_url && !$youtubeVideoId) onsubmit="window.open(@js($task->reference_url), '_blank', 'noopener')" @endif>
                                @csrf
                                <button type="submit"
                                        class="w-full py-2.5 px-4 rounded-xl bg-amber-500 text-white text-sm font-bold hover:bg-amber-600 shadow-sm transition">
                                    @if($detectedPlatform === 'facebook')
                                        ▶ Open Facebook & Start Detection
                                    @elseif($detectedPlatform === 'youtube' && $task->required_stay_seconds > 0)
                                        ▶ Start Watch Timer ({{ $task->required_stay_seconds }}s)
                                    @elseif($detectedPlatform === 'youtube')
                                        ▶ Open YouTube & Start Detection
                                    @else
                                        ▶ Start Task Timer ({{ $task->required_stay_seconds }}s)
                                    @endif
                                </button>
                            </form>
                        @else
                            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 text-xs text-emerald-800 space-y-1">
                                <div><strong>✓ {{ ucfirst($detectedPlatform) }} visit detected</strong> at {{ $allocation->action_opened_at->format('h:i:s A') }}</div>
                                @if($task->required_stay_seconds > 0 && $remainingSeconds <= 0)
                                    <div><strong>✓ Watch/stay duration verified!</strong> You can now upload your screenshot below.</div>
                                @endif
                            </div>

                            @if($task->required_stay_seconds > 0 && $remainingSeconds > 0)
                                <div class="text-center py-3 rounded-xl bg-slate-900 text-white">
                                    <div class="text-xs text-slate-400">Watch / Stay Time Remaining</div>
                                    <div id="countdownDisplay" class="text-3xl font-extrabold font-mono mt-1">
                                        {{ gmdate('i:s', $remainingSeconds) }}
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                @endif

                <!-- Step 1.5: Post-Timer Sponsored Ad Click Card (Shows automatically after timer finishes!) -->
                @if($needsAdClick)
                    <div id="sponsoredAdBox" class="bg-gradient-to-br from-amber-50 to-orange-50 rounded-2xl border-2 border-amber-300 p-6 shadow-sm space-y-3 {{ ($timerCompleted || $adClicked) ? '' : 'hidden' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-200 text-amber-900 text-[11px] font-bold uppercase">
                                Sponsored Ad
                            </span>
                            <span class="text-xs font-bold {{ $adClicked ? 'text-emerald-700' : 'text-amber-800' }}">
                                {{ $adClicked ? 'Ad Clicked ✓' : 'Action Required' }}
                            </span>
                        </div>

                        <h3 class="font-bold text-slate-900 text-base">
                            {{ $task->ad_title ?: 'Click This Sponsored Ad to Unlock Your Reward' }}
                        </h3>

                        @if($adClicked)
                            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 text-xs text-emerald-800">
                                <strong>✓ Ad click verified</strong> at {{ $allocation->ad_clicked_at->format('h:i:s A') }}. You can now submit your screenshot or claim your reward below!
                            </div>
                        @else
                            <p class="text-xs text-slate-600">
                                Your website timer is complete! Click the sponsored Ad below to open it and unlock submission/reward.
                            </p>
                            <form method="POST" action="{{ route('customer.tasks.ad_click', $task) }}"
                                  @if($task->ad_url) onsubmit="window.open(@js($task->ad_url), '_blank', 'noopener')" @endif>
                                @csrf
                                <button type="submit"
                                        class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 text-white text-sm font-extrabold hover:from-amber-600 hover:to-orange-700 shadow transition">
                                    🔗 Click Sponsored Ad & Continue ↗
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                <!-- Step 2: Submission / Screenshot Upload Card -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <div>
                        <h2 class="font-bold text-slate-900">
                            {{ $needsActionStart ? 'Step 2: Upload Screenshot Proof' : 'Submit Task Proof' }}
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            @if($requiresFile)
                                Upload your screenshot proof. Once Admin approves it, ৳{{ number_format((float) $dynamicReward, 2) }} will be added to your wallet.
                            @else
                                Complete the timer and click submit to claim your reward.
                            @endif
                        </p>
                    </div>

                    <form method="POST" action="{{ route('customer.tasks.submit', $task) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @if($allocation?->visit_token)
                            <input type="hidden" name="visit_token" value="{{ $allocation->visit_token }}">
                        @endif

                        @if($requiresFile)
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Upload {{ $task->allow_multiple_evidence ? 'Screenshots / Files' : 'Screenshot / File' }} *
                                </label>
                                <label class="flex flex-col items-center justify-center w-full border-2 border-dashed border-slate-300 rounded-xl p-5 cursor-pointer hover:border-indigo-400 hover:bg-indigo-50/30 transition">
                                    <svg class="w-8 h-8 text-slate-400 mb-2" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="text-xs font-semibold text-indigo-600">Click to select screenshot / file</span>
                                    <span class="text-[11px] text-slate-400 mt-0.5">
                                        Accepted: {{ $acceptAttr }} • Max {{ round($task->max_evidence_size_kb / 1024, 1) }}MB
                                        {{ $task->allow_multiple_evidence ? '• Multiple allowed' : '• Single file' }}
                                    </span>
                                    <input type="file"
                                           name="evidences[]"
                                           id="evidenceInput"
                                           accept="{{ $acceptAttr }}"
                                           {{ $task->allow_multiple_evidence ? 'multiple' : '' }}
                                           required
                                           onchange="previewEvidences(this)"
                                           class="hidden">
                                </label>

                                <!-- Live Image Preview -->
                                <div id="evidencePreviewGrid" class="mt-3 grid grid-cols-2 gap-2 hidden"></div>
                            </div>
                        @endif

                        <div>
                            <label for="user_notes" class="block text-sm font-medium text-slate-700 mb-1">Notes (Optional)</label>
                            <textarea name="user_notes" id="user_notes" rows="3" placeholder="Add your YouTube/Facebook account name or notes for Admin..."
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('user_notes') }}</textarea>
                        </div>

                        <button type="submit"
                                id="submitTaskBtn"
                                {{ $canSubmitNow ? '' : 'disabled' }}
                                class="w-full py-3 px-4 rounded-xl bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-700 disabled:bg-slate-300 disabled:cursor-not-allowed shadow-sm transition">
                            @if($needsActionStart && !$actionOpened)
                                Complete Step 1 First to Unlock Upload
                            @elseif($remainingSeconds > 0)
                                Wait {{ gmdate('i:s', $remainingSeconds) }} to Submit...
                            @elseif($needsAdClick && !$adClicked)
                                Click the Sponsored Ad Above to Unlock
                            @else
                                {{ $requiresFile ? 'Submit Screenshot for Admin Review' : 'Complete & Claim Reward' }}
                            @endif
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function previewEvidences(input) {
        const grid = document.getElementById('evidencePreviewGrid');
        grid.innerHTML = '';
        if (!input.files || input.files.length === 0) {
            grid.classList.add('hidden');
            return;
        }
        grid.classList.remove('hidden');

        Array.from(input.files).forEach(file => {
            const card = document.createElement('div');
            card.className = 'rounded-xl border border-slate-200 overflow-hidden bg-slate-50';

            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = e => {
                    card.innerHTML = `
                        <img src="${e.target.result}" class="w-full h-28 object-cover">
                        <div class="px-2 py-1 text-[11px] text-slate-600 truncate">${file.name}</div>
                    `;
                };
                reader.readAsDataURL(file);
            } else {
                card.innerHTML = `
                    <div class="h-28 flex items-center justify-center text-xs font-bold text-indigo-600 bg-indigo-50">PDF FILE</div>
                    <div class="px-2 py-1 text-[11px] text-slate-600 truncate">${file.name}</div>
                `;
            }

            grid.appendChild(card);
        });
    }

    function formatMMSS(sec) {
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        return `${m}:${s}`;
    }

    @if($timerStarted && $remainingSeconds > 0)
        (function () {
            let remaining = {{ $remainingSeconds }};
            const display = document.getElementById('countdownDisplay');
            const badge = document.getElementById('timerStatusBadge');
            const submitBtn = document.getElementById('submitTaskBtn');

            const needsAdClick = {{ $needsAdClick ? 'true' : 'false' }};
            const adBox = document.getElementById('sponsoredAdBox');

            const interval = setInterval(() => {
                remaining -= 1;
                if (remaining <= 0) {
                    clearInterval(interval);
                    if (display) display.textContent = '00:00 ✓';
                    if (badge) {
                        badge.textContent = 'Verified ✓';
                        badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700';
                    }
                    if (needsAdClick) {
                        if (adBox) adBox.classList.remove('hidden');
                        if (submitBtn) submitBtn.textContent = 'Click the Sponsored Ad Above to Unlock';
                    } else if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = {{ $requiresFile ? "'Submit Screenshot for Admin Review'" : "'Complete & Claim Reward'" }};
                    }
                } else {
                    if (display) display.textContent = formatMMSS(remaining);
                    if (submitBtn) submitBtn.textContent = `Wait ${formatMMSS(remaining)} to Submit...`;
                }
            }, 1000);
        })();
    @endif
</script>
@endpush
