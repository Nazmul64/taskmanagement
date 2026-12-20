@extends('admin.layouts.app')

@section('title', 'Admin Profile')
@section('header', 'Admin Profile & Security')

@section('content')
<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="flex flex-col sm:flex-row items-center gap-5">
            @if($admin->avatar_url)
                <img id="adminAvatarPreview" src="{{ $admin->avatar_url }}" alt="{{ $admin->name }}" class="w-20 h-20 rounded-full object-cover border-2 border-emerald-200 shadow-sm">
            @else
                <div id="adminAvatarPh" class="w-20 h-20 rounded-full bg-slate-900 text-white text-2xl font-bold flex items-center justify-center shadow-sm">
                    {{ strtoupper(substr($admin->name, 0, 1)) }}
                </div>
                <img id="adminAvatarPreview" src="" class="hidden w-20 h-20 rounded-full object-cover border-2 border-emerald-200 shadow-sm">
            @endif
            <div class="space-y-1.5 text-center sm:text-left">
                <div class="font-bold text-slate-900 text-lg">{{ $admin->name }}</div>
                <div class="text-xs text-slate-500">{{ $admin->email }} • Role: {{ ucfirst(str_replace('_', ' ', $admin->role)) }}</div>
                <label class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold cursor-pointer">
                    Change Profile Picture
                    <input type="file" name="avatar" accept="image/*" class="hidden" onchange="previewAdminImg(this)">
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                <input type="text" name="name" value="{{ old('name', $admin->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address *</label>
                <input type="email" name="email" value="{{ old('email', $admin->email) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone', $admin->phone) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 space-y-3">
            <h3 class="text-sm font-bold text-slate-800">Change Password (Optional)</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="password" name="current_password" placeholder="Current password" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input type="password" name="new_password" placeholder="New password (min 6)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input type="password" name="new_password_confirmation" placeholder="Confirm new password" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <button type="submit" class="px-6 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm">
            Save Admin Profile
        </button>
    </form>
</div>
<script>
function previewAdminImg(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById('adminAvatarPreview');
        const ph = document.getElementById('adminAvatarPh');
        img.src = e.target.result;
        img.classList.remove('hidden');
        if (ph) ph.classList.add('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
@endsection
