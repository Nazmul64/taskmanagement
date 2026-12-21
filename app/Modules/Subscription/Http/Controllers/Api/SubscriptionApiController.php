<?php

namespace App\Modules\Subscription\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Subscription\Models\SubscriptionHistory;
use App\Modules\Subscription\Models\SubscriptionNotification;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Wallet\Services\WalletFinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SubscriptionApiController extends Controller
{
    public function __construct(
        private readonly SubscriptionEngineService $subscriptionEngine,
        private readonly WalletFinanceService $walletFinance
    ) {}

    public function plans(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $activeSubs = $user ? $this->subscriptionEngine->getActiveValidSubscriptions($user) : collect();
        $activePlanIds = $activeSubs->pluck('subscription_plan_id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $plans = \Illuminate\Support\Facades\Cache::remember('api_active_plans_raw', 300, function () {
            return SubscriptionPlan::with('features')
                ->where('status', 'active')
                ->orderBy('display_order')
                ->orderBy('price_bdt')
                ->get();
        })
            ->map(fn (SubscriptionPlan $plan) => [
                'id' => $plan->id,
                'is_current_active' => in_array((int) $plan->id, $activePlanIds, true),
                'name' => $plan->name,
                'slug' => $plan->slug,
                'image_url' => $plan->image_url,
                'description' => $plan->description,
                'price_bdt' => (float) $plan->price_bdt,
                'profit_percentage' => (float) $plan->profit_percentage,
                'profit_amount' => $plan->profit_amount,
                'total_return_amount' => $plan->total_return_amount,
                'duration_value' => $plan->duration_value,
                'duration_unit' => $plan->duration_unit,
                'duration_label' => $plan->duration_label,
                'daily_task_limit' => $plan->daily_task_limit,
                'per_task_reward' => $plan->per_task_reward !== null ? (float) $plan->per_task_reward : null,
                'daily_earning_amount' => $plan->daily_earning_amount,
                'task_reset_hours' => (int) ($plan->task_reset_hours ?? 12),
                'total_task_limit' => $plan->total_task_limit,
                'max_daily_reward' => $plan->max_daily_reward !== null ? (float) $plan->max_daily_reward : null,
                'min_withdrawal_eligibility' => (float) $plan->min_withdrawal_eligibility,
                'facebook_url' => $plan->facebook_url,
                'youtube_url' => $plan->youtube_url,
                'website_url' => $plan->website_url,
                'has_website_visit' => (bool) $plan->has_website_visit,
                'website_visit_timer_seconds' => (int) $plan->website_visit_timer_seconds,
                'ad_title' => $plan->ad_title,
                'ad_url' => $plan->ad_url,
                'display_order' => (int) $plan->display_order,
                'features' => $plan->features->map(fn ($f) => [
                    'label' => $f->feature_label,
                    'value' => $f->feature_value,
                ]),
            ]);

        return response()->json([
            'active_subscriptions' => $activeSubs->map(fn ($s) => [
                'id' => $s->id,
                'subscription_plan_id' => $s->subscription_plan_id,
                'package_name' => $s->plan?->name,
                'daily_task_limit' => (int) ($s->plan?->daily_task_limit ?? 0),
                'remaining_days' => $s->remaining_days,
                'expiration_date' => $s->expiration_date?->toIso8601String(),
            ])->values(),
            'combined_daily_limit' => (int) $activeSubs->sum(fn ($s) => (int) ($s->plan?->daily_task_limit ?? 0)),
            'plans' => $plans,
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $sub = $this->subscriptionEngine->getActiveValidSubscription($request->user());

        return response()->json([
            'active_subscription' => $sub ? [
                'id' => $sub->id,
                'subscription_code' => $sub->subscription_code,
                'package_name' => $sub->plan->name,
                'image_url' => $sub->plan->image_url,
                'purchase_amount' => (float) $sub->purchase_amount,
                'profit_percentage' => (float) $sub->plan->profit_percentage,
                'profit_amount' => $sub->plan->profit_amount,
                'total_return_amount' => $sub->plan->total_return_amount,
                'facebook_url' => $sub->plan->facebook_url,
                'youtube_url' => $sub->plan->youtube_url,
                'website_url' => $sub->plan->website_url,
                'has_website_visit' => (bool) $sub->plan->has_website_visit,
                'website_visit_timer_seconds' => (int) $sub->plan->website_visit_timer_seconds,
                'ad_title' => $sub->plan->ad_title,
                'ad_url' => $sub->plan->ad_url,
                'activation_date' => $sub->activation_date?->toIso8601String(),
                'expiration_date' => $sub->expiration_date?->toIso8601String(),
                'remaining_days' => $sub->remaining_days,
                'daily_task_limit' => $sub->plan->daily_task_limit,
                'min_withdrawal_eligibility' => (float) $sub->plan->min_withdrawal_eligibility,
                'status' => $sub->status,
                'is_free_grant' => $sub->is_free_grant,
            ] : null,
        ]);
    }

    public function purchase(Request $request): JsonResponse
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
            $result = $this->subscriptionEngine->requestPurchase(
                $request->user(),
                $plan,
                $validated['payment_method'],
                $validated['transaction_id'],
                $validated['sender_number'],
                $proofPath
            );

            return response()->json([
                'message' => 'Subscription payment submitted for Admin verification.',
                'subscription' => $result['subscription'],
                'payment' => $result['payment'],
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function purchaseWithWallet(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);

        try {
            $subscription = $this->walletFinance->purchasePlanWithWallet($request->user(), $plan);

            return response()->json([
                'message' => "Package '{$plan->name}' purchased & activated instantly using your Wallet Balance!",
                'subscription' => $subscription,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function history(Request $request): JsonResponse
    {
        $subscriptions = $request->user()
            ->subscriptions()
            ->with(['plan', 'payments'])
            ->latest()
            ->get()
            ->map(fn ($sub) => [
                'id' => $sub->id,
                'subscription_code' => $sub->subscription_code,
                'package_name' => $sub->plan?->name,
                'purchase_amount' => (float) $sub->purchase_amount,
                'activation_date' => $sub->activation_date?->toIso8601String(),
                'expiration_date' => $sub->expiration_date?->toIso8601String(),
                'remaining_days' => $sub->remaining_days,
                'status' => $sub->status,
                'is_free_grant' => $sub->is_free_grant,
                'created_at' => $sub->created_at?->toIso8601String(),
            ]);

        $events = SubscriptionHistory::with('plan')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(50)
            ->get();

        return response()->json([
            'subscriptions' => $subscriptions,
            'events' => $events,
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $notifications = SubscriptionNotification::where('user_id', $request->user()->id)
            ->latest()
            ->limit(50)
            ->get();

        return response()->json([
            'unread_count' => $notifications->where('is_read', false)->count(),
            'notifications' => $notifications,
        ]);
    }

    public function markNotificationRead(Request $request, SubscriptionNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json(['message' => 'Marked as read.']);
    }
}
