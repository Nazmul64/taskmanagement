@extends('admin.layouts.app')

@section('title', 'Tasks Management')
@section('header', 'Micro-Job Tasks & Dynamic Rewards')

@section('content')
<div class="flex items-center justify-between gap-4">
    <p class="text-sm text-slate-600">Create Facebook (Follow/Like/Comment/Share), YouTube (Subscribe/Watch), or Website Visit + Ad Click tasks. Use ↑/↓/⤒ to control exact display order.</p>
    <a href="{{ route('admin.tasks.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg shrink-0">
        + Create New Task
    </a>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Order</th>
                <th class="px-4 py-3">Task & Type</th>
                <th class="px-4 py-3">Reward</th>
                <th class="px-4 py-3">Evidence / Timer / Ad</th>
                <th class="px-4 py-3">Submissions</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($tasks as $task)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1">
                            <span class="text-xs font-bold text-slate-500 w-6">#{{ $task->display_order }}</span>
                            <form method="POST" action="{{ route('admin.tasks.reorder', $task) }}" class="inline">
                                @csrf
                                <input type="hidden" name="direction" value="top">
                                <button title="Move to Top" class="px-1.5 py-0.5 text-[11px] rounded bg-slate-100 hover:bg-indigo-100 text-slate-700">⤒</button>
                            </form>
                            <form method="POST" action="{{ route('admin.tasks.reorder', $task) }}" class="inline">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button title="Move Up" class="px-1.5 py-0.5 text-[11px] rounded bg-slate-100 hover:bg-indigo-100 text-slate-700">↑</button>
                            </form>
                            <form method="POST" action="{{ route('admin.tasks.reorder', $task) }}" class="inline">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button title="Move Down" class="px-1.5 py-0.5 text-[11px] rounded bg-slate-100 hover:bg-indigo-100 text-slate-700">↓</button>
                            </form>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $task->title }}</div>
                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                            @if($task->posted_by_role === 'client')
                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                    Client: {{ $task->client?->name ?? 'User' }} (৳{{ number_format((float) $task->total_budget, 0) }})
                                </span>
                            @endif
                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-semibold">
                                {{ str_replace('_', ' ', ucfirst($task->platform_type ?? 'general')) }}
                            </span>
                            <span class="text-xs text-slate-500">{{ $task->category->name ?? 'N/A' }} {{ $task->subcategory_name ? '› '.$task->subcategory_name : '' }}</span>
                        </div>
                        @if ($task->reference_url)
                            <a href="{{ $task->reference_url }}" target="_blank" class="text-xs text-indigo-600 hover:underline truncate block max-w-[240px] mt-0.5">{{ $task->reference_url }}</a>
                        @endif
                    </td>
                    <td class="px-4 py-3 font-semibold text-emerald-700 whitespace-nowrap">৳{{ number_format((float) $task->reward_amount, 2) }}</td>
                    <td class="px-4 py-3 text-xs space-y-0.5">
                        <div>{{ ucfirst(str_replace('_', ' ', $task->required_evidence_type)) }}</div>
                        @if ($task->required_stay_seconds > 0)
                            <div class="text-indigo-600 font-medium">Timer: {{ $task->required_stay_seconds }}s</div>
                        @endif
                        @if ($task->requires_ad_click)
                            <div class="text-amber-700 font-semibold">Post-Timer Ad Click ✓</div>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $task->submissions_count }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $task->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ ucfirst($task->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                        @if($task->posted_by_role === 'client' && $task->approval_status === 'pending_admin')
                            <form method="POST" action="{{ route('admin.tasks.client.approve', $task) }}" class="inline">
                                @csrf
                                <button class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Approve Live</button>
                            </form>
                            <form method="POST" action="{{ route('admin.tasks.client.reject', $task) }}" class="inline-flex items-center gap-1">
                                @csrf
                                <input type="text" name="reason" required placeholder="Reject reason" class="w-24 rounded border border-slate-300 px-2 py-0.5 text-xs">
                                <button class="px-2 py-1 rounded bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">Reject & Refund</button>
                            </form>
                        @endif
                        <a href="{{ route('admin.tasks.edit', $task) }}" class="text-indigo-600 hover:underline text-xs font-medium">Edit</a>
                        <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}" class="inline" onsubmit="return confirm('Archive this task?')">
                            @csrf @method('DELETE')
                            <button class="text-rose-600 hover:underline text-xs font-medium">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No tasks created yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $tasks->links() }}</div>
</div>
@endsection
