@if(isset($notices) && $notices->isNotEmpty())
    <div class="space-y-2.5">
        @foreach($notices as $notice)
            @php
                $style = match($notice->type) {
                    'success' => ['box' => 'bg-emerald-50 border-emerald-200 text-emerald-950', 'badge' => 'bg-emerald-600 text-white', 'icon' => '✓', 'label' => 'Notice'],
                    'warning' => ['box' => 'bg-amber-50 border-amber-300 text-amber-950', 'badge' => 'bg-amber-500 text-slate-950', 'icon' => '⚠', 'label' => 'Alert'],
                    'urgent' => ['box' => 'bg-rose-50 border-rose-300 text-rose-950', 'badge' => 'bg-rose-600 text-white', 'icon' => '!', 'label' => 'Urgent'],
                    default => ['box' => 'bg-sky-50 border-sky-200 text-sky-950', 'badge' => 'bg-sky-600 text-white', 'icon' => 'i', 'label' => 'Notice'],
                };
            @endphp
            <div class="rounded-2xl border px-4 py-3.5 shadow-xs flex items-start gap-3 {{ $style['box'] }}">
                <span class="w-7 h-7 rounded-full flex items-center justify-center font-extrabold text-xs shrink-0 mt-0.5 {{ $style['badge'] }}">
                    {{ $style['icon'] }}
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full {{ $style['badge'] }}">
                            📢 {{ $style['label'] }}
                        </span>
                        <h3 class="font-bold text-sm">{{ $notice->title }}</h3>
                    </div>
                    <p class="text-xs sm:text-[13px] opacity-90 mt-1 whitespace-pre-line leading-relaxed">{{ $notice->body }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endif
