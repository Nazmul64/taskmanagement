<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\Slider;
use Illuminate\Http\JsonResponse;

class SettingsApiController extends Controller
{
    public function show(): JsonResponse
    {
        $s = SiteSetting::current();

        return response()->json([
            'settings' => [
                'app_name' => $s->app_name,
                'website_name' => $s->website_name,
                'website_tagline' => $s->website_tagline,
                'website_title' => $s->website_title,
                'app_logo_url' => $s->app_logo_url,
                'website_logo_url' => $s->website_logo_url,
                'website_favicon_url' => $s->website_favicon_url,
                'usdt_to_bdt_rate' => $s->usdt_rate,
            ],
        ]);
    }

    public function sliders(): JsonResponse
    {
        $sliders = Slider::activeCached()->map(fn (Slider $sl) => [
            'id' => $sl->id,
            'image_url' => $sl->image_url,
            'link_url' => $sl->link_url,
            'display_order' => (int) $sl->display_order,
        ])->values();

        return response()->json(['sliders' => $sliders]);
    }

    public function notices(): JsonResponse
    {
        $notices = \App\Models\Notice::activeCached()->map(fn (\App\Models\Notice $n) => [
            'id' => $n->id,
            'title' => $n->title,
            'body' => $n->body,
            'type' => $n->type,
            'created_at' => $n->created_at?->toIso8601String(),
        ])->values();

        return response()->json(['notices' => $notices]);
    }

    public function privacyPolicy(): JsonResponse
    {
        $s = SiteSetting::current();

        return response()->json([
            'app_name' => $s->app_name ?? $s->website_name ?? 'Social Community Workspace',
            'privacy_policy' => $s->effective_privacy_policy,
            'terms_of_service' => $s->terms_of_service ?? '',
            'privacy_url' => url('/privacy-policy'),
            'account_deletion_url' => url('/account-deletion'),
        ]);
    }
}
