@php
    $lvlColors = [
        0 => 'border-emerald-500 bg-emerald-50 text-emerald-800',
        1 => 'border-rose-400 bg-rose-50 text-rose-800',
        2 => 'border-amber-400 bg-amber-50 text-amber-800',
        3 => 'border-sky-400 bg-sky-50 text-sky-800',
    ];
    $ringColor = $lvlColors[$node['level']] ?? 'border-indigo-400 bg-indigo-50 text-indigo-800';
    $children = $node['children'] ?? [];
@endphp

<li>
    <div class="inline-flex flex-col items-center bg-white rounded-2xl border-2 {{ explode(' ', $ringColor)[0] }} shadow-sm px-3.5 py-3 min-w-[136px] max-w-[165px]">
        <!-- Profile Picture -->
        @if(!empty($node['avatar_url']))
            <img src="{{ $node['avatar_url'] }}" alt="{{ $node['display_name'] }}"
                 class="w-12 h-12 rounded-full object-cover border-2 {{ explode(' ', $ringColor)[0] }} shadow-sm">
        @else
            <div class="w-12 h-12 rounded-full {{ $ringColor }} border-2 flex items-center justify-center font-extrabold text-base shadow-sm">
                {{ strtoupper(substr($node['display_name'] ?? 'U', 0, 1)) }}
            </div>
        @endif

        <span class="mt-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ringColor }}">
            {{ $node['level'] === 0 ? 'YOU (ROOT)' : 'Level '.$node['level'] }}
        </span>

        <div class="font-bold text-xs text-slate-900 mt-1 truncate max-w-[140px]">{{ $node['display_name'] }}</div>
        <div class="text-[10px] text-slate-500 truncate max-w-[140px]">{{ $node['active_package'] ?? 'Free Trial' }}</div>

        @if($node['level'] > 0)
            <div class="mt-1 text-[11px] font-extrabold text-emerald-600">
                +৳{{ number_format((float) ($node['commission_earned'] ?? 0), 2) }}
            </div>
        @else
            <div class="mt-1 text-[11px] font-extrabold text-indigo-700">
                Total: ৳{{ number_format((float) ($node['commission_earned'] ?? 0), 2) }}
            </div>
        @endif
    </div>

    @if(!empty($children))
        <ul>
            @foreach($children as $childNode)
                @include('customer.referral._tree_node', ['node' => $childNode])
            @endforeach
        </ul>
    @endif
</li>
