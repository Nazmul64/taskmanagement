<?php

namespace App\Modules\Subscription\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Subscription\Models\SubscriptionHistory;
use App\Modules\Subscription\Models\SubscriptionPayment;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class UserSubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionEngineService $engine
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'all');

        $query = UserSubscription::with(['user', 'plan', 'payments'])->latest();

        match ($tab) {
            'active' => $query->where('status', 'active')->where('expiration_date', '>', now()),
            'expired' => $query->where('status', 'expired'),
            'suspended' => $query->where('status', 'suspended'),
            'pending' => $query->where('status', 'pending'),
            default => null,
        };

        $subscriptions = $query->paginate(20)->withQueryString();
        $renewalHistory = $tab === 'renewals'
            ? SubscriptionHistory::with(['user', 'plan', 'performer'])->latest()->paginate(25)
            : null;

        $users = User::where('role', 'user')->orderBy('name')->get();
        $plans = SubscriptionPlan::where('status', 'active')->orderBy('display_order')->get();

        return view('admin.subscriptions.users.index', compact(
            'tab',
            'subscriptions',
            'renewalHistory',
            'users',
            'plans'
        ));
    }

    public function grant(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = User::findOrFail($validated['user_id']);
        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);

        $this->engine->grantSubscriptionToUser($user, $plan, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', "Granted '{$plan->name}' access to {$user->name}.");
    }

    public function verifyPayment(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        try {
            $this->engine->verifyPaymentAndActivate($payment, $request->user());

            return back()->with('success', 'Payment verified and subscription activated.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectPayment(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->engine->rejectPayment($payment, $request->user(), $validated['rejection_reason']);

            return back()->with('success', 'Payment rejected and user notified.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function extend(Request $request, UserSubscription $subscription): RedirectResponse
    {
        $validated = $request->validate([
            'duration_value' => ['required', 'integer', 'min:1'],
            'duration_unit' => ['required', 'in:days,months,years'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $this->engine->extendSubscription(
            $subscription,
            (int) $validated['duration_value'],
            $validated['duration_unit'],
            $request->user(),
            $validated['notes'] ?? null
        );

        return back()->with('success', 'Subscription extended successfully.');
    }

    public function suspend(Request $request, UserSubscription $subscription): RedirectResponse
    {
        $this->engine->suspendSubscription($subscription, $request->user(), $request->input('reason'));

        return back()->with('success', 'Subscription suspended.');
    }

    public function resume(Request $request, UserSubscription $subscription): RedirectResponse
    {
        try {
            $this->engine->resumeSubscription($subscription, $request->user());

            return back()->with('success', 'Subscription resumed.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
