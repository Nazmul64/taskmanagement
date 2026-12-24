<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\SocialPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SocialPostAdminController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $settings = SiteSetting::current();

        $posts = SocialPost::with(['user:id,name,email,phone,avatar', 'sharedPost.user:id,name', 'reports.reporter:id,name'])
            ->withCount(['likes', 'comments', 'reports'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where('content', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            })
            ->orderByDesc('reports_count')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.social_posts.index', compact('posts', 'settings', 'search'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = SiteSetting::firstOrCreate([]);
        $settings->update([
            'social_posts_enabled' => $request->boolean('social_posts_enabled'),
            'social_image_posts_enabled' => $request->boolean('social_image_posts_enabled'),
        ]);
        SiteSetting::flushCache();

        return back()->with('success', 'Community posting settings updated!');
    }

    public function update(Request $request, SocialPost $post): RedirectResponse
    {
        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:5000'],
            'remove_image' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $imagePath = $post->image;
        if ($request->boolean('remove_image') && $imagePath) {
            if (is_file(public_path($imagePath))) {
                @unlink(public_path($imagePath));
            }
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($imagePath && is_file(public_path($imagePath))) {
                @unlink(public_path($imagePath));
            }
            $file = $request->file('image');
            $relDir = 'uploads/posts/'.now()->format('Y/m');
            $dir = public_path($relDir);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'post_'.now()->format('YmdHis').'_'.Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $filename);
            $imagePath = $relDir.'/'.$filename;
        }

        $post->update([
            'content' => trim((string) ($validated['content'] ?? '')) ?: null,
            'image' => $imagePath,
        ]);

        return back()->with('success', 'Community post updated by Admin!');
    }

    public function destroy(SocialPost $post): RedirectResponse
    {
        if ($post->image && is_file(public_path($post->image))) {
            @unlink(public_path($post->image));
        }
        $post->delete();

        return back()->with('success', 'Community post deleted permanently.');
    }
}
