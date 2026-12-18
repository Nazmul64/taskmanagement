@extends('admin.layouts.app')

@section('title', 'Subscription Packages')
@section('header', 'Dynamic Subscription Packages')

@section('content')
<div class="flex items-center justify-between gap-4">
    <p class="text-sm text-slate-600">All durations, prices, profit %, images (`public/uploads/subscription`), links, and ordering sync live to Website & App.</p>
    <a href="{{ route('admin.plans.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg shrink-0">
        + Create New Subscription
    </a>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Order</th>
                <th class="px-4 py-3">Package</th>
                <th class="px-4 py-3">Price & Profit</th>
                <th class="px-4 py-3">Validity & Slots</th>
                <th class="px-4 py-3">Links / Web Timer</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($plans as $plan)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1">
                            <span class="text-xs font-bold text-slate-500 w-6">#{{ $plan->display_order }}</span>
                            <form method="POST" action="{{ route('admin.plans.reorder', $plan) }}" class="inline">
                                @csrf
                                <input type="hidden" name="direction" value="top">
                                <button title="Move to Top" class="px-1.5 py-0.5 text-[11px] rounded bg-slate-100 hover:bg-indigo-100 text-slate-700">⤒</button>
                            </form>
                            <form method="POST" action="{{ route('admin.plans.reorder', $plan) }}" class="inline">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button title="Move Up" class="px-1.5 py-0.5 text-[11px] rounded bg-slate-100 hover:bg-indigo-100 text-slate-700">↑</button>
                            </form>
                            <form method="POST" action="{{ route('admin.plans.reorder', $plan) }}" class="inline">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button title="Move Down" class="px-1.5 py-0.5 text-[11px] rounded bg-slate-100 hover:bg-indigo-100 text-slate-700">↓</button>
                            </form>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            @if($plan->image_url)
                                <img src="{{ $plan->image_url }}" alt="{{ $plan->name }}" class="w-16 h-9 rounded-lg object-cover border border-slate-200 shrink-0">
                            @else
                                <div class="w-16 h-9 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-[10px] text-slate-400 shrink-0">No Image</div>
                            @endif
                            <div>
                                <div class="font-semibold text-slate-900">{{ $plan->name }}</div>
                                <div class="text-xs text-slate-500">{{ $plan->user_subscriptions_count }} subscribers</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="font-semibold text-slate-900">৳{{ number_format((float) $plan->price_bdt, 2) }}</div>
                        @if((float) $plan->profit_percentage > 0)
                            <div class="text-xs text-emerald-700 font-medium">
                                +{{ rtrim(rtrim(number_format((float) $plan->profit_percentage, 2), '0'), '.') }}% Profit (+৳{{ number_format($plan->profit_amount, 0) }})
                            </div>
                            <div class="text-[11px] text-indigo-700 font-semibold">
                                Total Return: ৳{{ number_format($plan->total_return_amount, 0) }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-xs">
                        <div class="font-semibold text-slate-800">{{ $plan->duration_label }}</div>
                        <div class="text-indigo-700 font-medium">{{ $plan->daily_task_limit }} tasks/day</div>
                        <div class="text-slate-500">Min Withdraw: ৳{{ number_format((float) $plan->min_withdrawal_eligibility, 0) }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs space-y-0.5">
                        @if($plan->facebook_url)
                            <div><span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-medium">FB Link ✓</span></div>
                        @endif
                        @if($plan->youtube_url)
                            <div><span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-medium">YT Link ✓</span></div>
                        @endif
                        @if($plan->has_website_visit || $plan->website_url)
                            <div><span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-medium">Web Timer: {{ $plan->website_visit_timer_seconds }}s</span></div>
                        @endif
                        @if(!$plan->facebook_url && !$plan->youtube_url && !$plan->website_url)
                            <span class="text-slate-400">No links set</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $plan->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ ucfirst($plan->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                        <a href="{{ route('admin.plans.edit', $plan) }}" class="text-indigo-600 hover:underline text-xs font-medium">Edit</a>
                        <form method="POST" action="{{ route('admin.plans.toggle', $plan) }}" class="inline">
                            @csrf
                            <button class="text-amber-600 hover:underline text-xs font-medium">
                                {{ $plan->status === 'active' ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="inline" onsubmit="return confirm('Delete this package? Plans with transactions will be soft-deleted.')">
                            @csrf
                            @method('DELETE')
                            <button class="text-rose-600 hover:underline text-xs font-medium">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No subscription packages created yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
