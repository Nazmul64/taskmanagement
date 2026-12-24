@extends('admin.layouts.app')

@section('title', 'App & Website Settings')
@section('header', 'App & Website Branding Settings')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-6 max-w-4xl">
    <div class="mb-5">
        <h3 class="text-base font-bold text-slate-900">General Branding (Synced to Website & Flutter App)</h3>
        <p class="text-xs text-slate-500 mt-0.5">
            All logos and favicon uploaded here are saved inside <code class="px-1.5 py-0.5 bg-slate-100 rounded text-indigo-700">public/uploads/setting/</code> and applied automatically across the Website, Admin Panel, and Flutter App.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">App Name (Mobile App) *</label>
                <input type="text" name="app_name" value="{{ old('app_name', $settings->app_name) }}" required
                       placeholder="e.g. Task Earn Pro"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Website Name *</label>
                <input type="text" name="website_name" value="{{ old('website_name', $settings->website_name) }}" required
                       placeholder="e.g. Task Platform"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Website Tagline / Subtitle</label>
                <input type="text" name="website_tagline" value="{{ old('website_tagline', $settings->website_tagline) }}"
                       placeholder="e.g. Web & App Workspace"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Website Browser Title *</label>
                <input type="text" name="website_title" value="{{ old('website_title', $settings->website_title) }}" required
                       placeholder="e.g. Task Platform — Earn Daily Rewards"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">USDT to BDT Exchange Rate (1 USDT = ? BDT) *</label>
                <input type="number" step="0.01" min="1" max="10000" name="usdt_to_bdt_rate" value="{{ old('usdt_to_bdt_rate', $settings->usdt_rate) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="text-[11px] text-slate-500 mt-1">Used to convert balances & Binance/TRC20 deposits/withdrawals for USDT accounts.</p>
            </div>
        </div>

        <!-- Logos & Favicon Uploads -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-2 border-t border-slate-100">
            <!-- Website Logo -->
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/70 space-y-3">
                <div>
                    <label class="block text-sm font-semibold text-slate-800">Website Logo</label>
                    <p class="text-[11px] text-slate-500">Saved to `public/uploads/setting/`</p>
                </div>
                <div class="h-24 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-2 overflow-hidden">
                    <img id="preview_website_logo"
                         src="{{ $settings->website_logo_url ?? '' }}"
                         alt="Website Logo"
                         class="max-h-20 object-contain {{ $settings->website_logo_url ? '' : 'hidden' }}">
                    <span id="placeholder_website_logo" class="text-xs text-slate-400 {{ $settings->website_logo_url ? 'hidden' : '' }}">No Logo Uploaded</span>
                </div>
                <input type="file" name="website_logo" accept="image/*" onchange="previewSettingImg(this, 'website_logo')" class="w-full text-xs">
            </div>

            <!-- App Logo -->
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/70 space-y-3">
                <div>
                    <label class="block text-sm font-semibold text-slate-800">Mobile App Logo</label>
                    <p class="text-[11px] text-slate-500">Saved to `public/uploads/setting/`</p>
                </div>
                <div class="h-24 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-2 overflow-hidden">
                    <img id="preview_app_logo"
                         src="{{ $settings->app_logo_url ?? '' }}"
                         alt="App Logo"
                         class="max-h-20 object-contain {{ $settings->app_logo_url ? '' : 'hidden' }}">
                    <span id="placeholder_app_logo" class="text-xs text-slate-400 {{ $settings->app_logo_url ? 'hidden' : '' }}">No Logo Uploaded</span>
                </div>
                <input type="file" name="app_logo" accept="image/*" onchange="previewSettingImg(this, 'app_logo')" class="w-full text-xs">
            </div>

            <!-- Website Favicon -->
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/70 space-y-3">
                <div>
                    <label class="block text-sm font-semibold text-slate-800">Website Favicon</label>
                    <p class="text-[11px] text-slate-500">Any size • Saved to `public/uploads/setting/`</p>
                </div>
                <div class="h-24 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-2 overflow-hidden">
                    <img id="preview_website_favicon"
                         src="{{ $settings->website_favicon_url ?? '' }}"
                         alt="Favicon"
                         class="w-12 h-12 object-contain {{ $settings->website_favicon_url ? '' : 'hidden' }}">
                    <span id="placeholder_website_favicon" class="text-xs text-slate-400 {{ $settings->website_favicon_url ? 'hidden' : '' }}">No Favicon Uploaded</span>
                </div>
                <input type="file" name="website_favicon" accept=".ico,.png,.jpg,.jpeg,.webp,.svg" onchange="previewSettingImg(this, 'website_favicon')" class="w-full text-xs">
            </div>
        </div>

        <!-- Privacy Policy & Terms of Service (Play Store & Website Legal Pages) -->
        <div class="pt-4 border-t border-slate-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-bold text-slate-900">Privacy Policy & Terms (Google Play Store & Website)</h4>
                    <p class="text-xs text-slate-500">Edit your Privacy Policy here. It is automatically published at <a href="{{ url('/privacy-policy') }}" target="_blank" class="text-indigo-600 font-semibold underline">{{ url('/privacy-policy') }}</a> and inside the Flutter App.</p>
                </div>
                <a href="{{ url('/account-deletion') }}" target="_blank" class="text-xs font-semibold text-emerald-700 hover:underline">Account Deletion URL ↗</a>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Privacy Policy Content</label>
                <textarea name="privacy_policy" rows="9" placeholder="Enter your Privacy Policy text (leave empty to use the built-in Play Store ready policy)..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono leading-relaxed">{{ old('privacy_policy', $settings->privacy_policy ?: $settings->effective_privacy_policy) }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Terms of Service (Optional)</label>
                <textarea name="terms_of_service" rows="4" placeholder="Optional Terms of Service text..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono leading-relaxed">{{ old('terms_of_service', $settings->terms_of_service) }}</textarea>
            </div>
        </div>

        <div class="pt-2">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-6 py-2.5 rounded-lg shadow-sm">
                Save Branding & Privacy Settings
            </button>
        </div>
    </form>
</div>

<script>
function previewSettingImg(input, key) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById('preview_' + key);
        const ph = document.getElementById('placeholder_' + key);
        if (img) {
            img.src = e.target.result;
            img.classList.remove('hidden');
        }
        if (ph) ph.classList.add('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
@endsection
