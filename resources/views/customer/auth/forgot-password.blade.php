@extends('customer.layouts.app')

@section('title', 'Forgot Password')

@section('content')
    <div class="max-w-md mx-auto py-10">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 space-y-5">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Forgot Password</h1>
                <p class="text-sm text-slate-500 mt-1">Enter your registered email or phone number to receive a 6-digit verification code.</p>
            </div>

            <form method="POST" action="{{ route('password.forgot.send') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email or Phone Number</label>
                    <input type="text" name="identifier" value="{{ old('identifier') }}" required autofocus placeholder="you@example.com or 017XXXXXXXX"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold transition">
                    Send Reset Code
                </button>
            </form>

            <p class="text-center text-xs text-slate-500">
                Remembered your password? <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:underline">Back to Sign In</a>
            </p>
        </div>
    </div>
@endsection
