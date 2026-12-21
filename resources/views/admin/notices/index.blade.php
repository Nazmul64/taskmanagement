@extends('admin.layouts.app')

@section('title', 'Notice Board')
@section('header', 'Dynamic Notice Board (Website & App)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Add Notice Form -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h3 class="font-semibold text-slate-900 mb-1">Publish New Notice</h3>
        <p class="text-xs text-slate-500 mb-4">Any active notice automatically appears on the <strong>Customer Website</strong> and <strong>Flutter Mobile App</strong>.</p>
        <form method="POST" action="{{ route('admin.notices.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Notice Title *</label>
                <input type="text" name="title" required placeholder="e.g. Important Withdraw Update!" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Notice Type *</label>
                <select name="type" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="info">Info (Blue)</option>
                    <option value="success">Success / Offer (Green)</option>
                    <option value="warning">Warning / Alert (Amber)</option>
                    <option value="urgent">Urgent Notice (Red)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Message / Details *</label>
                <textarea name="body" rows="4" required placeholder="Write the full notice for customers..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Display Order (Lower = Top)</label>
                <input type="number" name="display_order" value="0" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                Publish immediately (Visible to users)
            </label>
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold py-2.5 rounded-lg">
                + Publish Notice
            </button>
        </form>
    </div>

    <!-- Notices List -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-semibold text-slate-900">All Notices ({{ $notices->count() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Notice</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($notices as $notice)
                        @php
                            $badgeCls = match($notice->type) {
                                'success' => 'bg-emerald-100 text-emerald-700',
                                'warning' => 'bg-amber-100 text-amber-800',
                                'urgent' => 'bg-rose-100 text-rose-700',
                                default => 'bg-sky-100 text-sky-700',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3 text-slate-500 align-top">#{{ $notice->display_order }}</td>
                            <td class="px-4 py-3 align-top">
                                <div class="font-semibold text-slate-900">{{ $notice->title }}</div>
                                <div class="text-xs text-slate-600 mt-0.5 whitespace-pre-line max-w-md">{{ $notice->body }}</div>
                            </td>
                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $badgeCls }}">{{ ucfirst($notice->type) }}</span>
                            </td>
                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $notice->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $notice->is_active ? 'Live' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right align-top whitespace-nowrap space-x-1.5 text-xs">
                                <button type="button"
                                        data-edit="{{ json_encode([
                                            'action' => route('admin.notices.update', $notice),
                                            'title' => $notice->title,
                                            'body' => $notice->body,
                                            'type' => $notice->type,
                                            'display_order' => (int) $notice->display_order,
                                            'is_active' => (bool) $notice->is_active,
                                        ]) }}"
                                        onclick="openNoticeEditModal(JSON.parse(this.dataset.edit))"
                                        class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-semibold">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.notices.toggle', $notice) }}" class="inline">
                                    @csrf
                                    <button class="px-2.5 py-1 rounded bg-amber-50 text-amber-700 hover:bg-amber-100 font-semibold">{{ $notice->is_active ? 'Hide' : 'Show' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.notices.destroy', $notice) }}" class="inline" onsubmit="return confirm('Delete this notice?')">
                                    @csrf @method('DELETE')
                                    <button class="px-2.5 py-1 rounded bg-rose-50 text-rose-600 hover:bg-rose-100 font-semibold">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No notices published yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Notice Modal -->
<div id="noticeEditModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target === this) closeNoticeEditModal()">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900">Edit Notice</h3>
            <button type="button" onclick="closeNoticeEditModal()" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <form id="noticeEditForm" method="POST" class="p-5 space-y-3">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Notice Title *</label>
                <input type="text" name="title" id="noticeEditTitle" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Type</label>
                    <select name="type" id="noticeEditType" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="info">Info (Blue)</option>
                        <option value="success">Success (Green)</option>
                        <option value="warning">Warning (Amber)</option>
                        <option value="urgent">Urgent (Red)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Order</label>
                    <input type="number" name="display_order" id="noticeEditOrder" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Message *</label>
                <textarea name="body" id="noticeEditBody" rows="4" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                <input type="checkbox" name="is_active" value="1" id="noticeEditActive" class="rounded border-slate-300">
                Active (Visible to users)
            </label>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeNoticeEditModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openNoticeEditModal(data) {
        document.getElementById('noticeEditForm').action = data.action;
        document.getElementById('noticeEditTitle').value = data.title;
        document.getElementById('noticeEditBody').value = data.body;
        document.getElementById('noticeEditType').value = data.type;
        document.getElementById('noticeEditOrder').value = data.display_order;
        document.getElementById('noticeEditActive').checked = data.is_active;
        document.getElementById('noticeEditModal').classList.remove('hidden');
    }
    function closeNoticeEditModal() {
        document.getElementById('noticeEditModal').classList.add('hidden');
    }
</script>
@endsection
