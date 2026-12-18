@extends('admin.layouts.app')

@section('title', 'Admin Audit Logs')
@section('header', 'Admin Activity Audit Logs')

@section('content')
<div class="flex flex-wrap gap-2">
    @foreach (['all' => 'All Modules', 'subscription' => 'Subscription', 'task' => 'Task', 'wallet' => 'Wallet'] as $key => $label)
        <a href="{{ route('admin.audit.index', ['module' => $key]) }}"
            class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $module === $key ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Timestamp</th>
                <th class="px-4 py-3">Admin</th>
                <th class="px-4 py-3">Module</th>
                <th class="px-4 py-3">Action</th>
                <th class="px-4 py-3">Description</th>
                <th class="px-4 py-3">IP</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($logs as $log)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                    <td class="px-4 py-3 font-medium">{{ $log->admin->email ?? 'System' }}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-xs uppercase">{{ $log->module }}</span></td>
                    <td class="px-4 py-3 font-mono text-xs">{{ $log->action }}</td>
                    <td class="px-4 py-3 text-xs text-slate-700">{{ $log->description }}</td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No audit logs yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $logs->links() }}</div>
</div>
@endsection
