<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Subscription\Models\SubscriptionHistory;
use App\Modules\Subscription\Models\SubscriptionNotification;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Models\UserSubscription;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Wallet\Models\PaymentMethod;
use App\Modules\Wallet\Services\WalletFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CustomerSubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionEngineService $subscriptionEngine,
        private readonly WalletFinanceService $walletFinance
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeSubs = $this->subscriptionEngine->getActiveValidSubscriptions($user);
        $activeSub = $activeSubs->first();
        $activePlanIds = $activeSubs->pluck('subscription_plan_id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $pendingSub = UserSubscription::with(['plan', 'payments'])
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        $plans = SubscriptionPlan::with('features')
            ->where('status', 'active')
            ->orderBy('display_order')
            ->orderBy('price_bdt')
            ->get();

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('supports_deposit', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $selectedPlanId = $request->integer('plan') ?: null;

        return view('customer.subscriptions.index', compact(
            'plans',
            'activeSub',
            'activeSubs',
            'activePlanIds',
            'pendingSub',
            'paymentMethods',
            'selectedPlanId'
        ));
    }

    public function purchase(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'transaction_id' => ['required', 'string', 'max:100', 'unique:subscription_payments,transaction_id'],
            'sender_number' => ['required', 'string', 'max:50'],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $relDir = 'uploads/payment_proofs/'.now()->format('Y/m');
            $dir = public_path($relDir);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'pay_'.now()->format('YmdHis').'_'.\Illuminate\Support\Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $filename);
            $proofPath = $relDir.'/'.$filename;
        }

        try {
            $this->subscriptionEngine->requestPurchase(
                $request->user(),
                $plan,
                $validated['payment_method'],
                $validated['transaction_id'],
                $validated['sender_number'],
                $proofPath
            );

            return redirect()
                ->route('customer.subscriptions.history')
                ->with('success', "Subscription payment for '{$plan->name}' submitted! Waiting for Admin verification.");
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function purchaseWithWallet(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);

        try {
            $this->walletFinance->purchasePlanWithWallet($request->user(), $plan);

            return redirect()
                ->route('customer.dashboard')
                ->with('success', "Package '{$plan->name}' purchased & activated instantly using your Wallet Balance!");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function history(Request $request): View
    {
        $user = $request->user();

        $subscriptions = $user->subscriptions()
            ->with(['plan', 'payments'])
            ->latest()
            ->get();

        $events = SubscriptionHistory::with('plan')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(50)
            ->get();

        return view('customer.subscriptions.history', compact('subscriptions', 'events'));
    }

    public function notifications(Request $request): View
    {
        $notifications = SubscriptionNotification::where('user_id', $request->user()->id)
            ->latest()
            ->limit(50)
            ->get();

        return view('customer.notifications.index', compact('notifications'));
    }

    public function markNotificationRead(Request $request, SubscriptionNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        SubscriptionNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
