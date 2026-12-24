@extends('admin.layouts.app')

@section('title', 'Task Submissions Review')
@section('header', 'Task Submissions Review Queue')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2">
        @foreach (['all' => 'All', 'pending' => 'Pending ('.$pendingCount.')', 'under_review' => 'Under Review', 'approved' => 'Approved ('.$approvedCount.')', 'rejected' => 'Rejected', 'resubmission_required' => 'Resubmission Required'] as $key => $label)
            <a href="{{ route('admin.submissions.index', ['status' => $key]) }}"
                class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="flex items-center gap-2">
        <button type="button" id="bulkDeleteBtn" onclick="submitBulkDelete()"
            class="hidden px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-xs transition">
            Delete Selected Approved (<span id="selectedApprovedCount">0</span>)
        </button>
    </div>
</div>

<form id="bulkDeleteForm" method="POST" action="{{ route('admin.submissions.bulk_delete_approved') }}" class="hidden">
    @csrf
    <div id="bulkDeleteInputs"></div>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-3 py-3 w-10">
                    <input type="checkbox" id="selectAllApproved" title="Select All Approved"
                        onchange="toggleAllApproved(this)"
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                </th>
                <th class="px-4 py-3">Submission ID</th>
                <th class="px-4 py-3">User & Phone</th>
                <th class="px-4 py-3">Task</th>
                <th class="px-4 py-3">Evidence</th>
                <th class="px-4 py-3">Reward</th>
                <th class="px-4 py-3">Submitted At</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($submissions as $sub)
                @php
                    $isPending = in_array($sub->status, ['pending', 'under_review', 'resubmission_required'], true);
                    $isApproved = $sub->status === 'approved';
                @endphp
                <tr class="{{ $isPending ? 'bg-amber-50/40' : '' }}">
                    <td class="px-3 py-3">
                        @if($isApproved)
                            <input type="checkbox" value="{{ $sub->id }}" onchange="updateBulkCount()"
                                class="approved-checkbox rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                        @else
                            <span class="text-slate-300 text-xs">—</span>
                        @endif
                    </td>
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
                        @if($isApproved)
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Approved ✓</span>
                        @elseif($sub->status === 'rejected')
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700">Rejected</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">{{ ucfirst(str_replace('_', ' ', $sub->status)) }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                            @if($isPending)
                                <form method="POST" action="{{ route('admin.submissions.approve', $sub) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold">
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.submissions.reject', $sub) }}" class="inline" onsubmit="return confirm('Reject this submission?')">
                                    @csrf
                                    <input type="hidden" name="reason" value="Rejected by Admin">
                                    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold">
                                        Reject
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('admin.submissions.show', $sub) }}" class="bg-indigo-600 text-white px-2.5 py-1.5 rounded-lg text-xs font-medium hover:bg-indigo-700">
                                Inspect
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-8 text-center text-slate-400">No submissions found.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $submissions->links() }}</div>
</div>

<script>
function toggleAllApproved(master) {
    document.querySelectorAll('.approved-checkbox').forEach(cb => {
        cb.checked = master.checked;
    });
    updateBulkCount();
}

function updateBulkCount() {
    const checked = document.querySelectorAll('.approved-checkbox:checked');
    const btn = document.getElementById('bulkDeleteBtn');
    const cnt = document.getElementById('selectedApprovedCount');
    cnt.textContent = checked.length;
    if (checked.length > 0) {
        btn.classList.remove('hidden');
    } else {
        btn.classList.add('hidden');
    }
}

function submitBulkDelete() {
    const checked = document.querySelectorAll('.approved-checkbox:checked');
    if (checked.length === 0) return;
    if (!confirm(`Permanently delete ${checked.length} approved submission(s)? This cannot be undone.`)) return;
    const container = document.getElementById('bulkDeleteInputs');
    container.innerHTML = '';
    checked.forEach(cb => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'submission_ids[]';
        inp.value = cb.value;
        container.appendChild(inp);
    });
    document.getElementById('bulkDeleteForm').submit();
}
</script>
@endsection
