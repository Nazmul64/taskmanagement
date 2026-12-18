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
                    <th class="px-4 py-3 text-right">Edit / Archive</th>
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

                            <!-- Inline Edit Subcategories Drawer -->
                            <details class="mt-2">
                                <summary class="text-xs font-semibold text-indigo-600 cursor-pointer hover:underline">Edit Category & Subcategories</summary>
                                <form method="POST" action="{{ route('admin.categories.update', $cat) }}" class="mt-2 p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                                    @csrf @method('PUT')
                                    <div class="grid grid-cols-3 gap-2">
                                        <input type="text" name="name" value="{{ $cat->name }}" required class="col-span-2 rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        <input type="number" name="display_order" value="{{ $cat->display_order }}" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <textarea name="subcategories_text" rows="4" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs" placeholder="One subcategory per line">{{ implode("\n", $subs) }}</textarea>
                                    <input type="hidden" name="is_active" value="1">
                                    <button type="submit" class="px-3 py-1.5 rounded bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">Save Changes</button>
                                </form>
                            </details>
                        </td>
                        <td class="px-4 py-3 align-top">{{ $cat->tasks_count }}</td>
                        <td class="px-4 py-3 text-right align-top">
                            <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" onsubmit="return confirm('Archive this category?')">
                                @csrf @method('DELETE')
                                <button class="text-rose-600 text-xs hover:underline">Archive</button>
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
@endsection
