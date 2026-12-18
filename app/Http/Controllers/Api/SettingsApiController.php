<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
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
            ],
        ]);
    }
}
