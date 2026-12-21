<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Referral\Services\ReferralTrackingService;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Task\Services\ClientJobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function __construct(
        private readonly ReferralTrackingService $referralTracking
    ) {}

    public function referralRedirect(Request $request, string $code): RedirectResponse
    {
        $attr = $this->referralTracking->recordVisit(
            $code,
            $request->ip(),
            $request->userAgent(),
            $request->query('src', 'app')
        );

        if ($attr) {
            $request->session()->put('referral_code', $attr->referral_code);
            $request->session()->put('referral_visitor_token', $attr->visitor_token);
        }

        return redirect()->route('register', ['ref' => strtoupper(trim($code))]);
    }
    public function landing(): View
    {
        $plans = \Illuminate\Support\Facades\Cache::remember('api_active_plans_raw', 300, function () {
            return SubscriptionPlan::with('features')
                ->where('status', 'active')
                ->orderBy('display_order')
                ->orderBy('price_bdt')
                ->get();
        });

        $sliders = \App\Models\Slider::activeCached();
        $notices = \App\Models\Notice::activeCached();

        return view('customer.landing', compact('plans', 'sliders', 'notices'));
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('customer.dashboard');
        }

        return view('customer.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])
            ->orWhere('phone', $validated['email'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors(['email' => 'Invalid email/phone or password.'])
                ->onlyInput('email');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['email' => 'Your account has been blocked. Please contact Admin Support.'])
                ->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('customer.dashboard'));
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('customer.dashboard');
        }

        $refCode = strtoupper(trim((string) $request->query('ref', '')));
        if ($refCode !== '') {
            $attr = $this->referralTracking->recordVisit(
                $refCode,
                $request->ip(),
                $request->userAgent(),
                $request->query('src', 'web')
            );
            if ($attr) {
                $request->session()->put('referral_code', $attr->referral_code);
                $request->session()->put('referral_visitor_token', $attr->visitor_token);
            }
        }

        $prefillReferralCode = $refCode !== '' ? $refCode : (string) $request->session()->get('referral_code', '');
        $countries = ClientJobService::allCountriesDefaultBangladesh();
        $currencies = \App\Support\CurrencyHelper::dropdownOptions();
        $countryCurrencyMap = \App\Support\CurrencyHelper::countryToCurrencyMap();

        return view('customer.auth.register', compact('prefillReferralCode', 'countries', 'currencies', 'countryCurrencyMap'));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'country' => ['required', 'string', 'max:100'],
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

        $refCode = $validated['referral_code'] ?: $request->session()->get('referral_code');
        $visitorToken = $request->session()->get('referral_visitor_token');
        $this->referralTracking->attachReferrerOnRegistration($user, $refCode, $visitorToken, $request->ip());
        $request->session()->forget(['referral_code', 'referral_visitor_token']);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('customer.subscriptions.index')
            ->with('welcome_register', true)
            ->with('success', 'Registration successful! You have 3 FREE trial tasks/ads to try right away, or choose a subscription package to unlock full daily tasks and withdrawals.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
