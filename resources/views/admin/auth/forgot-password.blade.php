<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Forgot Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-8 space-y-5">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Admin Password Recovery</h1>
            <p class="text-sm text-slate-500 mt-1">We will send a 6-digit OTP to your Admin email (and Telegram group if connected).</p>
        </div>
        @if (session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs px-4 py-3 rounded-lg">{{ session('error') }}</div>
        @endif
        <form method="POST" action="{{ route('admin.password.forgot.send') }}" class="space-y-4">
            @csrf
            <input type="email" name="email" value="{{ old('email', 'admin@gmail.com') }}" required placeholder="Admin email" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
            <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 rounded-lg text-sm">Send Admin Reset Code</button>
        </form>
        <div class="text-center text-xs"><a href="{{ route('admin.login') }}" class="text-emerald-700 font-semibold hover:underline">Back to Admin Login</a></div>
    </div>
</body>
</html>
