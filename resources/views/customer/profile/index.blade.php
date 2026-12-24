@extends('customer.layouts.app')

@section('title', 'My Profile')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">My Profile & Account Summary</h1>
            <p class="text-sm text-slate-500 mt-0.5">Update your profile picture and review your personal deposit, withdrawal, and package stats.</p>
        </div>

        <!-- Account Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Total Deposited</div>
                <div class="text-2xl font-extrabold text-indigo-600 mt-1">৳{{ number_format($totalDeposited, 2) }}</div>
                <a href="{{ route('customer.wallet.index') }}" class="text-xs text-indigo-600 hover:underline mt-1 inline-block">View Deposit History →</a>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Total Withdrawn</div>
                <div class="text-2xl font-extrabold text-emerald-600 mt-1">৳{{ number_format($totalWithdrawn, 2) }}</div>
                <a href="{{ route('customer.wallet.index') }}" class="text-xs text-emerald-600 hover:underline mt-1 inline-block">View Withdrawal History →</a>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs text-slate-500">Packages Purchased</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalPackagesPurchased }}</div>
                <a href="{{ route('customer.subscriptions.history') }}" class="text-xs text-slate-600 hover:underline mt-1 inline-block">View Package History →</a>
            </div>
        </div>

        <!-- Profile Picture & Name Form -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <form method="POST" action="{{ route('customer.profile.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div class="flex flex-col sm:flex-row items-center gap-5">
                    <div class="relative shrink-0">
                        @if($user->avatar_url)
                            <img id="avatarPreview" src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                                 class="w-24 h-24 rounded-full object-cover border-4 border-indigo-100 shadow">
                        @else
                            <div id="avatarPlaceholder" class="w-24 h-24 rounded-full bg-indigo-600 text-white text-3xl font-bold flex items-center justify-center border-4 border-indigo-100 shadow">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <img id="avatarPreview" src="" alt="{{ $user->name }}"
                                 class="w-24 h-24 rounded-full object-cover border-4 border-indigo-100 shadow hidden">
                        @endif
                    </div>

                    <div class="space-y-2 text-center sm:text-left">
                        <div class="font-bold text-slate-900 text-lg flex items-center justify-center sm:justify-start gap-1.5">
                            <span>{{ $user->name }}</span>
                            @if($user->kyc_verified)
                                @include('partials.verified-badge')
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">{{ $user->email }} • {{ $user->phone }} • {{ $user->country }} ({{ $user->preferred_currency }})</div>
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                            <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 text-xs font-semibold cursor-pointer hover:bg-indigo-100 transition">
                                <span>Change Profile Picture</span>
                                <input type="file" name="avatar" accept="image/*" onchange="previewAvatar(this)" class="hidden">
                            </label>
                            <a href="{{ route('customer.kyc.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl {{ $user->kyc_verified ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-sky-600 text-white hover:bg-sky-700' }} text-xs font-semibold transition">
                                {{ $user->kyc_verified ? '✓ KYC Verified (Blue Tick)' : ($user->kyc_status === 'pending' ? '⏳ KYC Pending Review' : 'Submit KYC for Blue Tick →') }}
                            </a>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">My Referral Code</label>
                        <input type="text" value="{{ $user->referral_code ?? 'N/A' }}" readonly
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-mono font-bold text-emerald-700">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Change Password (Optional)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="password" name="new_password" placeholder="New password (min 6)" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <input type="password" name="new_password_confirmation" placeholder="Confirm new password" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>

                <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold shadow-sm transition">
                    Save Profile Changes
                </button>
            </form>
        </div>

        <!-- Delete Account Section (Google Play Policy Compliant) -->
        @if(!$user->isAdmin())
            <div id="delete-account" class="bg-white rounded-2xl border border-rose-200 p-6 shadow-xs space-y-3">
                <h2 class="text-base font-bold text-rose-700">Delete Account</h2>
                <p class="text-xs text-slate-600">
                    Permanently delete your account, profile access, and login credentials. This action cannot be undone.
                </p>
                <form method="POST" action="{{ route('customer.profile.delete_account') }}" onsubmit="return confirm('Are you sure you want to permanently delete your account? This cannot be undone.')" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @csrf
                    @method('DELETE')
                    <input type="password" name="password" required placeholder="Enter current password to confirm"
                           class="flex-1 px-3.5 py-2 rounded-xl border border-rose-300 text-sm focus:border-rose-500 focus:outline-none">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shrink-0">
                        Permanently Delete Account
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
function previewAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById('avatarPreview');
        const ph = document.getElementById('avatarPlaceholder');
        if (img) {
            img.src = e.target.result;
            img.classList.remove('hidden');
        }
        if (ph) ph.classList.add('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
@endpush
