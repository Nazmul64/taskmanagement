@extends('admin.layouts.app')

@section('title', 'Task Submissions Review')
@section('header', 'Task Submissions Review Queue')

@section('content')
<div class="flex flex-wrap gap-2">
    @foreach (['all' => 'All', 'pending' => 'Pending', 'under_review' => 'Under Review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'resubmission_required' => 'Resubmission Required'] as $key => $label)
        <a href="{{ route('admin.submissions.index', ['status' => $key]) }}"
            class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Submission ID</th>
                <th class="px-4 py-3">User & Phone</th>
                <th class="px-4 py-3">Task</th>
                <th class="px-4 py-3">Evidence</th>
                <th class="px-4 py-3">Requested Reward</th>
                <th class="px-4 py-3">Submitted At</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Review</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($submissions as $sub)
                <tr>
                    <td class="px-4 py-3 font-mono text-xs">{{ $sub->submission_code }}</td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-slate-900">{{ $sub->user->name ?? 'N/A' }}</div>
                        <div class="text-xs text-slate-500">{{ $sub->user->phone ?? $sub->user->email }}</div>
                    </td>
                    <td class="px-4 py-3">{{ $sub->task->title ?? 'N/A' }}</td>
                    <td class="px-4 py-3 text-xs">{{ $sub->evidences->count() }} file(s)</td>
                    <td class="px-4 py-3 font-semibold">৳{{ number_format($sub->requested_reward, 2) }}</td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $sub->submitted_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ $sub->status }}</span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.submissions.show', $sub) }}" class="bg-indigo-600 text-white px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-indigo-700">
                            Inspect & Review
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">No submissions found.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $submissions->links() }}</div>
</div>
@endsection
