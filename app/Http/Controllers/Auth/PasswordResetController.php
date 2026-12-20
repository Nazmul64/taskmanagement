<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TelegramNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    private function createAndDispatchOtp(User $user): string
    {
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        try {
            $appName = config('app.name', 'Nexplayuk');
            Mail::raw(
                "Hello {$user->name},\n\nYour password reset verification code (OTP) for {$appName} is: {$otp}\n\nThis code will expire in 30 minutes. If you did not request a password reset, you can safely ignore this email.",
                function ($m) use ($user, $appName) {
                    $m->to($user->email)->subject("{$appName} — Password Reset Code ({$user->email})");
                }
            );
        } catch (Throwable $e) {
            // Silently continue; Telegram alert / dev hint covers non-SMTP environments
        }

        if ($user->isAdmin()) {
            dispatch(function () use ($user, $otp) {
                TelegramNotifier::send("🔐 <b>ADMIN PASSWORD RESET OTP</b>\nEmail: {$user->email}\nCode: <code>{$otp}</code>\n(Expires in 30 minutes)");
            })->afterResponse();
        }

        return $otp;
    }

    private function verifyAndReset(User $user, string $otp, string $newPassword): bool
    {
        $row = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        if (! $row || ! $row->created_at) {
            return false;
        }

        if (now()->diffInMinutes(\Carbon\Carbon::parse($row->created_at)) > 30) {
            return false;
        }

        if (! Hash::check($otp, $row->token)) {
            return false;
        }

        $user->update(['password' => $newPassword]);
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        return true;
    }

    // ──────────────────────── Customer Website ────────────────────────
    public function showForgotForm(): View
    {
        return view('customer.auth.forgot-password', ['isAdmin' => false]);
    }

    public function sendResetCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:190'],
        ]);

        $user = User::where('email', $validated['identifier'])
            ->orWhere('phone', $validated['identifier'])
            ->first();

        if (! $user) {
            return back()->with('error', 'No account found with that email or phone number.');
        }

        $otp = $this->createAndDispatchOtp($user);
        $request->session()->put('reset_email', $user->email);

        $msg = config('mail.default') === 'log' || app()->environment('local')
            ? "Reset code generated! (Dev mode OTP: {$otp})"
            : 'A 6-digit password reset code has been sent to your email address.';

        return redirect()->route('password.reset.form')->with('success', $msg);
    }

    public function showResetForm(Request $request): View
    {
        $email = old('email', (string) $request->session()->get('reset_email', ''));

        return view('customer.auth.reset-password', ['email' => $email, 'isAdmin' => false]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (! $user || ! $this->verifyAndReset($user, $validated['otp'], $validated['password'])) {
            return back()->withInput()->with('error', 'Invalid or expired 6-digit reset code.');
        }

        $request->session()->forget('reset_email');

        return redirect()->route('login')->with('success', 'Password reset successfully! Please sign in with your new password.');
    }

    // ──────────────────────── Admin Panel ────────────────────────
    public function showAdminForgotForm(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function sendAdminResetCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $validated['email'])
            ->whereIn('role', ['admin', 'super_admin'])
            ->first();

        if (! $user) {
            return back()->with('error', 'No Admin account found with that email address.');
        }

        $otp = $this->createAndDispatchOtp($user);
        $request->session()->put('admin_reset_email', $user->email);

        $msg = config('mail.default') === 'log' || app()->environment('local')
            ? "Admin reset code generated! (Dev mode OTP: {$otp})"
            : 'A 6-digit reset code has been sent to your admin email (and Telegram if configured).';

        return redirect()->route('admin.password.reset.form')->with('success', $msg);
    }

    public function showAdminResetForm(Request $request): View
    {
        $email = old('email', (string) $request->session()->get('admin_reset_email', ''));

        return view('admin.auth.reset-password', compact('email'));
    }

    public function resetAdminPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::where('email', $validated['email'])
            ->whereIn('role', ['admin', 'super_admin'])
            ->first();

        if (! $user || ! $this->verifyAndReset($user, $validated['otp'], $validated['password'])) {
            return back()->withInput()->with('error', 'Invalid or expired 6-digit admin reset code.');
        }

        $request->session()->forget('admin_reset_email');

        return redirect()->route('admin.login')->with('success', 'Admin password updated successfully! Please sign in.');
    }

    // ──────────────────────── REST API (Flutter App) ────────────────────────
    public function apiForgot(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:190'],
        ]);

        $user = User::where('email', $validated['identifier'])
            ->orWhere('phone', $validated['identifier'])
            ->first();

        if (! $user) {
            return response()->json(['message' => 'No account found with that email or phone number.'], 404);
        }

        $otp = $this->createAndDispatchOtp($user);

        return response()->json([
            'message' => config('mail.default') === 'log' || app()->environment('local')
                ? "Reset code sent! (Dev OTP: {$otp})"
                : 'A 6-digit password reset code has been sent to your email.',
            'email' => $user->email,
        ]);
    }

    public function apiReset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (! $user || ! $this->verifyAndReset($user, $validated['otp'], $validated['password'])) {
            return response()->json(['message' => 'Invalid or expired 6-digit reset code.'], 422);
        }

        return response()->json([
            'message' => 'Password reset successfully! You can now sign in with your new password.',
        ]);
    }
}
