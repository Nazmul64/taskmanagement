<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Referral\Services\ReferralService;
use App\Modules\Referral\Services\ReferralTrackingService;
use App\Modules\Task\Services\ClientJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly ReferralTrackingService $referralTracking,
        private readonly ReferralService $referralService
    ) {}

    public function countries(): JsonResponse
    {
        $countries = ClientJobService::allCountriesDefaultBangladesh();

        return response()->json([
            'default_country' => 'Bangladesh',
            'default_currency' => 'BDT',
            'total' => count($countries),
            'countries' => $countries,
            'currencies' => \App\Support\CurrencyHelper::dropdownOptions(),
            'country_currencies' => \App\Support\CurrencyHelper::countryToCurrencyMap(),
            'country_zones' => ClientJobService::countryZones(),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'country' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'max:10'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'referral_code' => ['nullable', 'string', 'max:30'],
        ]);

        $country = ! empty($validated['country']) ? trim($validated['country']) : 'Bangladesh';
        $requestedCurrency = strtoupper(trim((string) ($validated['currency'] ?? '')));
        $currency = ($requestedCurrency !== '' && \App\Support\CurrencyHelper::isValidCode($requestedCurrency))
            ? $requestedCurrency
            : \App\Support\CurrencyHelper::defaultCurrencyForCountry($country);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'country' => $country,
            'currency' => $currency,
            'password' => $validated['password'],
            'role' => 'user',
            'is_active' => true,
            'wallet_balance' => 0,
            'referral_balance' => 0,
        ]);

        $this->referralTracking->attachReferrerOnRegistration(
            $user,
            $validated['referral_code'] ?? null,
            null,
            $request->ip()
        );
        $user->refresh();

        $token = $user->createToken('flutter-app')->plainTextToken;

        return response()->json([
            'message' => 'Registration successful.',
            'token' => $token,
            'user' => $this->formatUser($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])
            ->orWhere('phone', $validated['email'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account has been blocked. Please contact Admin Support.',
                'blocked' => true,
            ], 403);
        }

        $token = $user->createToken('flutter-app')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->formatUser($request->user()),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', \Illuminate\Validation\Rule::unique('users', 'phone')->ignore($user->id)],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif'],
            'new_password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [];
        if (! empty($validated['name'])) {
            $data['name'] = $validated['name'];
        }
        if (! empty($validated['email'])) {
            $data['email'] = $validated['email'];
        }
        if (! empty($validated['phone'])) {
            $data['phone'] = $validated['phone'];
        }
        if (! empty($validated['new_password'])) {
            $data['password'] = $validated['new_password'];
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $dir = public_path('uploads/avatars');
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $filename = 'user_'.$user->id.'_'.now()->format('YmdHis').'_'.\Illuminate\Support\Str::random(5).'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $data['avatar'] = 'uploads/avatars/'.$filename;
        }

        if (! empty($data)) {
            $user->update($data);
        }

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $this->formatUser($user->fresh()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return response()->json(['message' => 'Admin accounts cannot be self-deleted.'], 403);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! \Illuminate\Support\Facades\Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Incorrect password. Please try again.'], 422);
        }

        $user->tokens()->delete();
        $user->update(['is_active' => false]);
        $user->delete();

        return response()->json(['message' => 'Your account has been permanently deleted.']);
    }

    private function formatUser(User $user): array
    {
        if (! $user->referral_code) {
            $this->referralService->ensureUserReferralCode($user);
            $user->refresh();
        }

        $currCode = $user->preferred_currency;
        $currMeta = \App\Support\CurrencyHelper::currencies()[$currCode] ?? ['symbol' => '৳', 'rate' => 1.0];

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'country' => $user->country ?? 'Bangladesh',
            'currency' => $currCode,
            'currency_symbol' => $currMeta['symbol'],
            'currency_rate' => (float) $currMeta['rate'],
            'kyc_status' => $user->kyc_status ?? 'unverified',
            'kyc_verified' => (bool) $user->kyc_verified,
            'avatar_url' => $user->avatar_url,
            'role' => $user->role,
            'wallet_balance' => (float) $user->wallet_balance,
            'wallet_balance_formatted' => \App\Support\CurrencyHelper::formatFromBdt((float) $user->wallet_balance, $currCode),
            'referral_balance' => (float) $user->referral_balance,
            'referral_code' => $user->referral_code,
        ];
    }
}
