<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reset Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-8 space-y-5">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Set New Admin Password</h1>
            <p class="text-sm text-slate-500 mt-1">Enter your 6-digit OTP code and new password.</p>
        </div>
        @if (session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs px-4 py-3 rounded-lg">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs px-4 py-3 rounded-lg">{{ session('error') }}</div>
        @endif
        <form method="POST" action="{{ route('admin.password.reset.submit') }}" class="space-y-3.5">
            @csrf
            <input type="email" name="email" value="{{ $email }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
            <input type="text" name="otp" maxlength="6" required placeholder="6-digit OTP" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-mono tracking-widest">
            <input type="password" name="password" minlength="6" required placeholder="New password" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
            <input type="password" name="password_confirmation" minlength="6" required placeholder="Confirm new password" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-lg text-sm">Update Admin Password</button>
        </form>
    </div>
</body>
</html>
