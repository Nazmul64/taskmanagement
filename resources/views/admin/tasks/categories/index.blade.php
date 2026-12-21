@extends('admin.layouts.app')

@section('title', 'Task Categories & Subcategories')
@section('header', 'Dynamic Job Categories & Subcategories')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h3 class="font-semibold text-slate-800 mb-1">Create Category & Subcategories</h3>
        <p class="text-xs text-slate-500 mb-3">Categories and subcategories added here automatically appear in the Website & Flutter Post Job wizard.</p>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Category Name *</label>
                <input type="text" name="name" required placeholder="e.g. Tiktok / YouTube / Facebook" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Subcategories (One per line)</label>
                <textarea name="subcategories_text" rows="5" placeholder="Like / Follow&#10;Share a Video&#10;Watch a Video (up to 3m)&#10;Watch a Video (up to 5m)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Display Order</label>
                <input type="number" name="display_order" value="0" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold py-2.5 rounded-lg">Add Category</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Category & Subcategories</th>
                    <th class="px-4 py-3">Jobs</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($categories as $cat)
                    @php $subs = $cat->subcategories ?? []; @endphp
                    <tr>
                        <td class="px-4 py-3 text-slate-500 align-top">#{{ $cat->display_order }}</td>
                        <td class="px-4 py-3 align-top">
                            <div class="font-semibold text-slate-900 flex items-center gap-2 flex-wrap">
                                <span>{{ $cat->name }}</span>
                                <a href="{{ route('admin.subcategories.index', ['category_id' => $cat->id]) }}" class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[11px] hover:bg-indigo-100 font-semibold">{{ count($subs) }} subcategories →</a>
                            </div>
                            @if(!empty($subs))
                                <div class="flex flex-wrap gap-1 mt-1.5">
                                    @foreach(array_slice($subs, 0, 5) as $s)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px]">{{ $s }}</span>
                                    @endforeach
                                    @if(count($subs) > 5)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[11px]">+{{ count($subs) - 5 }} more</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top">{{ $cat->tasks_count }}</td>
                        <td class="px-4 py-3 text-right align-top whitespace-nowrap space-x-1.5">
                            <button type="button"
                                    data-edit="{{ json_encode([
                                        'action' => route('admin.categories.update', $cat),
                                        'name' => $cat->name,
                                        'description' => $cat->description ?? '',
                                        'display_order' => (int) $cat->display_order,
                                        'subcategories_text' => implode("\n", $subs),
                                    ]) }}"
                                    onclick="openCatEditModal(JSON.parse(this.dataset.edit))"
                                    class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" class="inline" onsubmit="return confirm('Delete / Archive this category?')">
                                @csrf @method('DELETE')
                                <button class="px-2.5 py-1 rounded bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Category Modal -->
<div id="catEditModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target === this) closeCatEditModal()">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900">Edit Category & Subcategories</h3>
            <button type="button" onclick="closeCatEditModal()" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <form id="catEditForm" method="POST" class="p-5 space-y-3">
            @csrf @method('PUT')
            <input type="hidden" name="is_active" value="1">
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Category Name *</label>
                    <input type="text" name="name" id="catEditName" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Order</label>
                    <input type="number" name="display_order" id="catEditOrder" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Description</label>
                <textarea name="description" id="catEditDesc" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Subcategories (One per line)</label>
                <textarea name="subcategories_text" id="catEditSubs" rows="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeCatEditModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openCatEditModal(data) {
        document.getElementById('catEditForm').action = data.action;
        document.getElementById('catEditName').value = data.name;
        document.getElementById('catEditOrder').value = data.display_order;
        document.getElementById('catEditDesc').value = data.description;
        document.getElementById('catEditSubs').value = data.subcategories_text;
        document.getElementById('catEditModal').classList.remove('hidden');
    }
    function closeCatEditModal() {
        document.getElementById('catEditModal').classList.add('hidden');
    }
</script>
@endsection
