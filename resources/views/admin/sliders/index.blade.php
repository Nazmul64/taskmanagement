@extends('admin.layouts.app')

@section('title', 'Homepage & App Sliders')
@section('header', 'Banner & Slider Management (Website & Flutter App)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-6 w-full shadow-sm">
    <h3 class="text-base font-bold text-slate-900">Upload Banner / Slider Images</h3>
    <p class="text-xs text-slate-500 mt-0.5 mb-4">
        Images are saved inside <code class="px-1.5 py-0.5 bg-slate-100 rounded text-emerald-700">public/uploads/slider/</code> and displayed as clean image-only banners across Website & Flutter App.
    </p>

    <form method="POST" action="{{ route('admin.sliders.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Select Image(s) (Multiple allowed) *</label>
                <input type="file" name="images[]" accept="image/*" multiple required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-slate-50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Optional Click Link</label>
                <input type="url" name="link_url" placeholder="https://..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
            + Upload Slider Image(s)
        </button>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse ($sliders as $slider)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col">
            <div class="bg-slate-100">
                <img src="{{ $slider->image_url }}" alt="Slider" class="w-full h-44 object-contain">
            </div>
            <div class="p-4 space-y-3 text-xs flex-1 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-block px-2 py-0.5 rounded-full font-bold {{ $slider->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                        #{{ $slider->display_order }} • {{ $slider->is_active ? 'Active' : 'Hidden' }}
                    </span>
                    <div class="flex items-center gap-1">
                        <form method="POST" action="{{ route('admin.sliders.reorder', $slider) }}">
                            @csrf
                            <input type="hidden" name="direction" value="up">
                            <button class="px-2 py-0.5 rounded border border-slate-200 hover:bg-slate-100">↑</button>
                        </form>
                        <form method="POST" action="{{ route('admin.sliders.reorder', $slider) }}">
                            @csrf
                            <input type="hidden" name="direction" value="down">
                            <button class="px-2 py-0.5 rounded border border-slate-200 hover:bg-slate-100">↓</button>
                        </form>
                    </div>
                </div>

                @if($slider->link_url)
                    <a href="{{ $slider->link_url }}" target="_blank" class="text-[11px] text-sky-600 hover:underline truncate block">{{ $slider->link_url }}</a>
                @endif

                <details class="border-t border-slate-100 pt-2">
                    <summary class="text-xs font-bold text-indigo-600 cursor-pointer hover:underline">Edit Banner</summary>
                    <form method="POST" action="{{ route('admin.sliders.update', $slider) }}" enctype="multipart/form-data" class="mt-2 p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                        @csrf @method('PUT')
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Replace Image (Optional)</label>
                            <input type="file" name="image" accept="image/*" class="w-full text-[11px]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Click Link URL</label>
                            <input type="url" name="link_url" value="{{ $slider->link_url }}" placeholder="https://..." class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                        </div>
                        <div class="grid grid-cols-2 gap-2 items-center">
                            <input type="number" min="0" name="display_order" value="{{ $slider->display_order }}" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs" title="Order">
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                <input type="checkbox" name="is_active" value="1" @checked($slider->is_active)>
                                Active
                            </label>
                        </div>
                        <button type="submit" class="w-full py-1.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                            Save Banner Changes
                        </button>
                    </form>
                </details>

                <div class="flex items-center justify-end gap-3 pt-1 border-t border-slate-100">
                    <form method="POST" action="{{ route('admin.sliders.toggle', $slider) }}">
                        @csrf
                        <button class="text-amber-600 font-semibold hover:underline">{{ $slider->is_active ? 'Hide' : 'Show' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.sliders.destroy', $slider) }}" onsubmit="return confirm('Delete this slider banner?')">
                        @csrf @method('DELETE')
                        <button class="text-rose-600 font-semibold hover:underline">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="md:col-span-3 bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400">
            No slider images uploaded yet. Upload images above to show them on Website & App.
        </div>
    @endforelse
</div>
@endsection
