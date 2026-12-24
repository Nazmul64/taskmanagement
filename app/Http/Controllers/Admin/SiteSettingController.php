<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function index(): View
    {
        $settings = SiteSetting::current();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:120'],
            'website_name' => ['required', 'string', 'max:120'],
            'website_tagline' => ['nullable', 'string', 'max:160'],
            'website_title' => ['required', 'string', 'max:160'],
            'usdt_to_bdt_rate' => ['required', 'numeric', 'min:1', 'max:10000'],
            'privacy_policy' => ['nullable', 'string', 'max:50000'],
            'terms_of_service' => ['nullable', 'string', 'max:50000'],
            'app_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg,gif,ico'],
            'website_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg,gif,ico'],
            'website_favicon' => ['nullable', 'file', 'mimes:ico,png,jpg,jpeg,webp,svg,gif'],
        ]);

        $settings = SiteSetting::current();
        $data = [
            'app_name' => $validated['app_name'],
            'website_name' => $validated['website_name'],
            'website_tagline' => $validated['website_tagline'] ?? 'Web & App Workspace',
            'website_title' => $validated['website_title'],
            'usdt_to_bdt_rate' => (float) $validated['usdt_to_bdt_rate'],
            'privacy_policy' => $validated['privacy_policy'] ?? $settings->privacy_policy,
            'terms_of_service' => $validated['terms_of_service'] ?? $settings->terms_of_service,
        ];

        foreach (['app_logo', 'website_logo', 'website_favicon'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $this->storeSettingImage($request, $field);
            }
        }

        $settings->update($data);
        SiteSetting::clearCache();

        return back()->with('success', 'App & Website settings updated! Changes are now live on Website, Admin Panel, and Flutter App.');
    }

    private function storeSettingImage(Request $request, string $field): string
    {
        $file = $request->file($field);
        $uploadDir = public_path('uploads/setting');
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = $field.'_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
        $file->move($uploadDir, $filename);

        return 'uploads/setting/'.$filename;
    }
}
