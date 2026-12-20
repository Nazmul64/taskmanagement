@extends('admin.layouts.app')

@section('title', 'Homepage & App Sliders')
@section('header', 'Image-Only Slider Management (Website & Flutter App)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-6 max-w-4xl">
    <h3 class="text-base font-bold text-slate-900">Upload Slider Images</h3>
    <p class="text-xs text-slate-500 mt-0.5 mb-4">
        Images are saved inside <code class="px-1.5 py-0.5 bg-slate-100 rounded text-emerald-700">public/uploads/slider/</code> and displayed as a clean <strong>image-only slider (no text overlay)</strong> on both the Website homepage and Flutter App.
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
                <label class="block text-xs font-semibold text-slate-700 mb-1">Optional Click Link (Leave blank for image only)</label>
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
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
            <img src="{{ $slider->image_url }}" alt="Slider" class="w-full h-44 object-cover bg-slate-100">
            <div class="p-4 flex items-center justify-between gap-2 text-xs">
                <div class="space-y-1">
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
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('admin.sliders.toggle', $slider) }}">
                        @csrf
                        <button class="text-amber-600 font-semibold hover:underline">{{ $slider->is_active ? 'Hide' : 'Show' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.sliders.destroy', $slider) }}" onsubmit="return confirm('Delete this slider image?')">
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
