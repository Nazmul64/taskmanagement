@extends('admin.layouts.app')

@section('title', 'Task Subcategories')
@section('header', 'Task Subcategories Management')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Add Subcategory Form -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <div class="flex items-center justify-between mb-1">
            <h3 class="font-semibold text-slate-800">Add Subcategory</h3>
            <a href="{{ route('admin.categories.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">Manage Categories</a>
        </div>
        <p class="text-xs text-slate-500 mb-4">Select a Parent Category and add one or multiple subcategories. They instantly sync to the Website, Flutter App, and Admin Create Task form.</p>

        <form method="POST" action="{{ route('admin.subcategories.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Parent Category *</label>
                <select name="task_category_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="">-- Select Category --</option>
                    @foreach ($allCategories as $cat)
                        <option value="{{ $cat->id }}" @selected(($selectedCategoryId ?? old('task_category_id')) == $cat->id)>
                            {{ $cat->name }} ({{ count($cat->subcategories ?? []) }} subcategories)
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Subcategory Name(s) *</label>
                <textarea name="subcategory_names" rows="4" required placeholder="Enter a single subcategory name, or multiple (one per line)&#10;e.g.&#10;Watch Time Video&#10;Page Follow & Like&#10;Post Share & Comment" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">{{ old('subcategory_names') }}</textarea>
                <p class="text-[11px] text-slate-500 mt-1">Tip: You can add one subcategory or paste multiple lines at once.</p>
            </div>

            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold py-2.5 rounded-lg">
                + Add Subcategory
            </button>
        </form>
    </div>

    <!-- Subcategories List -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-slate-800">All Subcategories ({{ count($rows) }})</h3>
                <p class="text-xs text-slate-500">Filter by category or search to edit/delete any subcategory.</p>
            </div>
            <form method="GET" action="{{ route('admin.subcategories.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="category_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                    <option value="">All Categories ({{ $allCategories->count() }})</option>
                    @foreach ($allCategories as $cat)
                        <option value="{{ $cat->id }}" @selected($selectedCategoryId == $cat->id)>
                            {{ $cat->name }} ({{ count($cat->subcategories ?? []) }})
                        </option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="Search subcategory..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs w-44">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-medium hover:bg-slate-900">Filter</button>
                @if($selectedCategoryId || $search !== '')
                    <a href="{{ route('admin.subcategories.index') }}" class="text-xs text-slate-500 hover:text-slate-700 underline">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Parent Category</th>
                        <th class="px-4 py-3">Subcategory Name</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $idx => $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold">
                                    {{ $row['category']->name }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ $row['name'] }}</div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                <button type="button"
                                        data-edit="{{ json_encode([
                                            'action' => route('admin.subcategories.update', $row['category']),
                                            'category' => $row['category']->name,
                                            'name' => $row['name'],
                                        ]) }}"
                                        onclick="openSubEditModal(JSON.parse(this.dataset.edit))"
                                        class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.subcategories.destroy', $row['category']) }}" onsubmit="return confirm('Delete subcategory &quot;{{ addslashes($row['name']) }}&quot; from {{ addslashes($row['category']->name) }}?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="name" value="{{ $row['name'] }}">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-slate-400">
                                No subcategories found. Add one using the form on the left.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Subcategory Modal -->
<div id="subEditModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target === this) closeSubEditModal()">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-900">Edit Subcategory</h3>
                <p id="subEditCategoryLabel" class="text-xs text-indigo-600 font-medium"></p>
            </div>
            <button type="button" onclick="closeSubEditModal()" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <form id="subEditForm" method="POST" class="p-5 space-y-4">
            @csrf @method('PUT')
            <input type="hidden" name="old_name" id="subEditOldName">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Subcategory Name *</label>
                <input type="text" name="new_name" id="subEditNewName" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeSubEditModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openSubEditModal(data) {
        document.getElementById('subEditForm').action = data.action;
        document.getElementById('subEditCategoryLabel').textContent = data.category;
        document.getElementById('subEditOldName').value = data.name;
        document.getElementById('subEditNewName').value = data.name;
        document.getElementById('subEditModal').classList.remove('hidden');
    }
    function closeSubEditModal() {
        document.getElementById('subEditModal').classList.add('hidden');
    }
</script>
@endsection
