<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Slider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SliderAdminController extends Controller
{
    public function index(): View
    {
        $sliders = Slider::orderBy('display_order')->orderBy('id')->get();

        return view('admin.sliders.index', compact('sliders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif'],
            'link_url' => ['nullable', 'url', 'max:500'],
        ]);

        $files = [];
        if ($request->hasFile('images')) {
            $files = $request->file('images');
        } elseif ($request->hasFile('image')) {
            $files = [$request->file('image')];
        }

        if (empty($files)) {
            return back()->with('error', 'Please select at least one slider image to upload.');
        }

        $uploadDir = public_path('uploads/slider');
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $order = (int) Slider::max('display_order');
        $count = 0;

        foreach ($files as $file) {
            $order++;
            $filename = 'slider_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);

            Slider::create([
                'image' => 'uploads/slider/'.$filename,
                'link_url' => $request->input('link_url'),
                'is_active' => true,
                'display_order' => $order,
            ]);
            $count++;
        }

        Slider::clearCache();

        return back()->with('success', "{$count} slider image(s) uploaded to public/uploads/slider/ and synced to Website & App!");
    }

    public function update(Request $request, Slider $slider): RedirectResponse
    {
        $validated = $request->validate([
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif'],
            'link_url' => ['nullable', 'url', 'max:500'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data = [
            'link_url' => $validated['link_url'] ?? null,
            'display_order' => isset($validated['display_order']) ? (int) $validated['display_order'] : $slider->display_order,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('image')) {
            $uploadDir = public_path('uploads/slider');
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $file = $request->file('image');
            $filename = 'slider_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $data['image'] = 'uploads/slider/'.$filename;
        }

        $slider->update($data);
        Slider::clearCache();

        return back()->with('success', 'Slider banner updated successfully!');
    }

    public function toggle(Slider $slider): RedirectResponse
    {
        $slider->update(['is_active' => ! $slider->is_active]);
        Slider::clearCache();

        return back()->with('success', 'Slider status updated.');
    }

    public function reorder(Request $request, Slider $slider): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', 'in:up,down,top,bottom'],
        ])['direction'];

        $ordered = Slider::orderBy('display_order')->orderBy('id')->get()->values();
        $index = $ordered->search(fn (Slider $s) => $s->id === $slider->id);

        if ($index !== false) {
            $items = $ordered->all();
            $current = $items[$index];

            if ($direction === 'up' && $index > 0) {
                [$items[$index - 1], $items[$index]] = [$items[$index], $items[$index - 1]];
            } elseif ($direction === 'down' && $index < count($items) - 1) {
                [$items[$index + 1], $items[$index]] = [$items[$index], $items[$index + 1]];
            } elseif ($direction === 'top') {
                array_splice($items, $index, 1);
                array_unshift($items, $current);
            } elseif ($direction === 'bottom') {
                array_splice($items, $index, 1);
                $items[] = $current;
            }

            foreach ($items as $pos => $item) {
                $item->update(['display_order' => $pos + 1]);
            }
        }

        Slider::clearCache();

        return back()->with('success', 'Slider order updated.');
    }

    public function destroy(Slider $slider): RedirectResponse
    {
        if ($slider->image && str_starts_with($slider->image, 'uploads/slider/')) {
            $fullPath = public_path($slider->image);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $slider->delete();
        Slider::clearCache();

        return back()->with('success', 'Slider image deleted.');
    }
}
