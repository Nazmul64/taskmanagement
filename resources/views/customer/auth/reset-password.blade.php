@extends('customer.layouts.app')

@section('title', 'Reset Password')

@section('content')
    <div class="max-w-md mx-auto py-10">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 space-y-5">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Set New Password</h1>
                <p class="text-sm text-slate-500 mt-1">Enter the 6-digit code and choose your new password.</p>
            </div>

            <form method="POST" action="{{ route('password.reset.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                    <input type="email" name="email" value="{{ $email }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">6-Digit Reset Code (OTP)</label>
                    <input type="text" name="otp" maxlength="6" required placeholder="123456" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono tracking-widest">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">New Password</label>
                    <input type="password" name="password" minlength="6" required placeholder="Minimum 6 characters" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password</label>
                    <input type="password" name="password_confirmation" minlength="6" required placeholder="Re-enter password" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition">
                    Reset Password
                </button>
            </form>
        </div>
    </div>
@endsection
