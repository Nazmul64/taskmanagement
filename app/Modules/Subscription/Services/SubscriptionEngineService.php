<?php

namespace App\Modules\Subscription\Services;

use App\Models\User;
use App\Modules\Audit\Services\AdminAuditService;
use App\Modules\Subscription\Models\SubscriptionHistory;
use App\Modules\Subscription\Models\SubscriptionNotification;
use App\Modules\Subscription\Models\SubscriptionPayment;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Models\UserSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SubscriptionEngineService
{
    public function __construct(
        private readonly AdminAuditService $auditService
    ) {}

    public function getActiveValidSubscriptions(User $user): \Illuminate\Support\Collection
    {
        // Auto-expire any elapsed active subscriptions for this user
        UserSubscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->whereNotNull('expiration_date')
            ->where('expiration_date', '<=', now())
            ->get()
            ->each(function (UserSubscription $sub) {
                $this->markExpired($sub);
            });

        return UserSubscription::with('plan.features')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('expiration_date', '>', now())
            ->orderByDesc('expiration_date')
            ->get();
    }

    public function getActiveValidSubscription(User $user): ?UserSubscription
    {
        return $this->getActiveValidSubscriptions($user)->first();
    }

    public function hasActivePlan(User $user, int $planId): bool
    {
        return $this->getActiveValidSubscriptions($user)
            ->contains(fn (UserSubscription $s) => (int) $s->subscription_plan_id === $planId);
    }

    public function requestPurchase(
        User $user,
        SubscriptionPlan $plan,
        string $paymentMethod,
        ?string $transactionId = null,
        ?string $senderNumber = null,
        ?string $paymentProofPath = null
    ): array {
        if ($plan->status !== 'active') {
            throw new RuntimeException('Selected subscription package is not active.');
        }

        if ($this->hasActivePlan($user, (int) $plan->id)) {
            throw new RuntimeException("এই প্যাকেজটি ({$plan->name}) অলরেডি কেনা হয়েছে! অনুগ্রহ করে নতুন কোনো প্যাকেজ কিনুন। (Package '{$plan->name}' is already purchased and active.)");
        }

        return DB::transaction(function () use ($user, $plan, $paymentMethod, $transactionId, $senderNumber, $paymentProofPath) {
            $sub = UserSubscription::create([
                'subscription_code' => $this->generateCode(),
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'purchase_amount' => $plan->price_bdt,
                'status' => 'pending',
                'is_free_grant' => false,
                'notes' => 'Pending payment verification',
            ]);

            $payment = SubscriptionPayment::create([
                'user_subscription_id' => $sub->id,
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'amount' => $plan->price_bdt,
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId ?: null,
                'sender_number' => $senderNumber,
                'payment_proof' => $paymentProofPath,
                'status' => 'pending',
            ]);

            SubscriptionHistory::create([
                'user_subscription_id' => $sub->id,
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'action' => 'created',
                'performed_by' => $user->id,
                'notes' => "Purchase requested via {$paymentMethod}",
            ]);

            return ['subscription' => $sub->load('plan'), 'payment' => $payment];
        });
    }

    public function verifyPaymentAndActivate(SubscriptionPayment $payment, User $admin): UserSubscription
    {
        if ($payment->status !== 'pending') {
            throw new RuntimeException('This payment has already been processed.');
        }

        return DB::transaction(function () use ($payment, $admin) {
            $lockedPayment = SubscriptionPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($lockedPayment->status !== 'pending') {
                throw new RuntimeException('This payment has already been processed.');
            }

            $sub = $lockedPayment->userSubscription()->lockForUpdate()->firstOrFail();
            $plan = $sub->plan;
            $user = $sub->user;

            $lockedPayment->update([
                'status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            // Allow multiple simultaneous active subscriptions across different plans;
            // only extend/replace if renewing the exact same plan
            $existingSamePlan = UserSubscription::where('user_id', $user->id)
                ->where('id', '!=', $sub->id)
                ->where('subscription_plan_id', $plan->id)
                ->where('status', 'active')
                ->where('expiration_date', '>', now())
                ->latest('expiration_date')
                ->first();

            $isRenewal = $existingSamePlan !== null;
            $activationDate = now();
            $baseStart = $isRenewal ? $existingSamePlan->expiration_date : $activationDate;
            $expirationDate = $plan->calculateExpirationFrom($baseStart);

            if ($existingSamePlan) {
                $existingSamePlan->update(['status' => 'expired']);
            }

            $existingActive = $existingSamePlan;

            $sub->update([
                'activation_date' => $activationDate,
                'expiration_date' => $expirationDate,
                'status' => 'active',
                'notes' => $isRenewal ? 'Renewed and activated after payment verification' : 'Activated after payment verification',
            ]);

            SubscriptionHistory::create([
                'user_subscription_id' => $sub->id,
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'action' => $isRenewal ? 'renewed' : 'activated',
                'old_expiration_date' => $existingActive?->expiration_date,
                'new_expiration_date' => $expirationDate,
                'performed_by' => $admin->id,
                'notes' => "Payment #{$lockedPayment->id} verified",
            ]);

            $this->notify(
                $user->id,
                $sub->id,
                'subscription_activated',
                $isRenewal ? 'Subscription Renewed!' : 'Subscription Activated!',
                "Your {$plan->name} subscription is now active until {$expirationDate->format('d M Y, h:i A')}."
            );

            $this->auditService->log(
                'subscription',
                'verify_payment_activate',
                "Verified payment #{$lockedPayment->id} and activated subscription {$sub->subscription_code} for user #{$user->id}",
                $sub,
                ['status' => 'pending'],
                ['status' => 'active', 'expiration_date' => $expirationDate->toIso8601String()],
                $admin->id
            );

            // Trigger Multi-Level Referral Commission Generation ONLY after verified subscription payment
            app(\App\Modules\Referral\Services\ReferralCommissionService::class)
                ->generateForSubscriptionPayment($lockedPayment->fresh());

            return $sub->fresh(['plan', 'user']);
        });
    }

    public function rejectPayment(SubscriptionPayment $payment, User $admin, string $reason): SubscriptionPayment
    {
        if ($payment->status !== 'pending') {
            throw new RuntimeException('This payment has already been processed.');
        }

        return DB::transaction(function () use ($payment, $admin, $reason) {
            $payment->update([
                'status' => 'rejected',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $sub = $payment->userSubscription;
            $sub->update([
                'status' => 'expired',
                'notes' => "Payment rejected: {$reason}",
            ]);

            $this->notify(
                $payment->user_id,
                $sub->id,
                'payment_rejected',
                'Subscription Payment Rejected',
                "Your payment for {$sub->plan->name} was rejected. Reason: {$reason}"
            );

            $this->auditService->log(
                'subscription',
                'reject_payment',
                "Rejected payment #{$payment->id} for user #{$payment->user_id}: {$reason}",
                $payment,
                ['status' => 'pending'],
                ['status' => 'rejected', 'rejection_reason' => $reason],
                $admin->id
            );

            return $payment;
        });
    }

    /**
     * Admin can directly grant a subscription package to a user without payment
     * (e.g., for invited friends/testers/team members).
     */
    public function grantSubscriptionToUser(
        User $user,
        SubscriptionPlan $plan,
        User $admin,
        ?string $notes = null
    ): UserSubscription {
        return DB::transaction(function () use ($user, $plan, $admin, $notes) {
            UserSubscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'expired']);

            $activationDate = now();
            $expirationDate = $plan->calculateExpirationFrom($activationDate);

            $sub = UserSubscription::create([
                'subscription_code' => $this->generateCode(),
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'purchase_amount' => 0,
                'activation_date' => $activationDate,
                'expiration_date' => $expirationDate,
                'status' => 'active',
                'is_free_grant' => true,
                'granted_by_admin_id' => $admin->id,
                'notes' => $notes ?: 'Directly granted by Admin',
            ]);

            SubscriptionHistory::create([
                'user_subscription_id' => $sub->id,
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'action' => 'admin_granted',
                'old_expiration_date' => null,
                'new_expiration_date' => $expirationDate,
                'performed_by' => $admin->id,
                'notes' => $notes ?: 'Directly granted by Admin',
            ]);

            $this->notify(
                $user->id,
                $sub->id,
                'subscription_activated',
                'Subscription Access Granted!',
                "Admin granted you {$plan->name} access ({$plan->daily_task_limit} daily tasks) valid until {$expirationDate->format('d M Y')}."
            );

            $this->auditService->log(
                'subscription',
                'admin_grant_subscription',
                "Admin granted plan '{$plan->name}' to user #{$user->id} ({$user->email})",
                $sub,
                null,
                $sub->toArray(),
                $admin->id
            );

            return $sub->load('plan', 'user');
        });
    }

    public function extendSubscription(
        UserSubscription $sub,
        int $value,
        string $unit,
        User $admin,
        ?string $notes = null
    ): UserSubscription {
        return DB::transaction(function () use ($sub, $value, $unit, $admin, $notes) {
            $oldExp = $sub->expiration_date;
            $base = ($oldExp && $oldExp->isFuture()) ? $oldExp->copy() : now();

            $newExp = match ($unit) {
                'days' => $base->addDays($value),
                'months' => $base->addMonths($value),
                'years' => $base->addYears($value),
                default => $base->addDays($value),
            };

            $sub->update([
                'expiration_date' => $newExp,
                'status' => 'active',
                'activation_date' => $sub->activation_date ?? now(),
            ]);

            SubscriptionHistory::create([
                'user_subscription_id' => $sub->id,
                'user_id' => $sub->user_id,
                'subscription_plan_id' => $sub->subscription_plan_id,
                'action' => 'extended',
                'old_expiration_date' => $oldExp,
                'new_expiration_date' => $newExp,
                'performed_by' => $admin->id,
                'notes' => $notes ?: "Extended by {$value} {$unit}",
            ]);

            $this->notify(
                $sub->user_id,
                $sub->id,
                'subscription_extended',
                'Subscription Extended',
                "Your {$sub->plan->name} subscription has been extended to {$newExp->format('d M Y, h:i A')}."
            );

            $this->auditService->log(
                'subscription',
                'extend_subscription',
                "Extended subscription {$sub->subscription_code} by {$value} {$unit}",
                $sub,
                ['expiration_date' => $oldExp?->toIso8601String()],
                ['expiration_date' => $newExp->toIso8601String()],
                $admin->id
            );

            return $sub->fresh();
        });
    }

    public function suspendSubscription(UserSubscription $sub, User $admin, ?string $reason = null): UserSubscription
    {
        return DB::transaction(function () use ($sub, $admin, $reason) {
            $oldStatus = $sub->status;
            $sub->update([
                'status' => 'suspended',
                'notes' => $reason ?: 'Suspended by Admin',
            ]);

            SubscriptionHistory::create([
                'user_subscription_id' => $sub->id,
                'user_id' => $sub->user_id,
                'subscription_plan_id' => $sub->subscription_plan_id,
                'action' => 'suspended',
                'old_expiration_date' => $sub->expiration_date,
                'new_expiration_date' => $sub->expiration_date,
                'performed_by' => $admin->id,
                'notes' => $reason ?: 'Suspended by Admin',
            ]);

            $this->notify(
                $sub->user_id,
                $sub->id,
                'subscription_suspended',
                'Subscription Suspended',
                'Your subscription has been suspended.'.($reason ? " Reason: {$reason}" : '')
            );

            $this->auditService->log(
                'subscription',
                'suspend_subscription',
                "Suspended subscription {$sub->subscription_code}",
                $sub,
                ['status' => $oldStatus],
                ['status' => 'suspended', 'reason' => $reason],
                $admin->id
            );

            return $sub->fresh();
        });
    }

    public function resumeSubscription(UserSubscription $sub, User $admin): UserSubscription
    {
        if ($sub->expiration_date && $sub->expiration_date->isPast()) {
            throw new RuntimeException('Cannot resume an expired subscription. Please extend it instead.');
        }

        return DB::transaction(function () use ($sub, $admin) {
            $oldStatus = $sub->status;
            $sub->update(['status' => 'active']);

            SubscriptionHistory::create([
                'user_subscription_id' => $sub->id,
                'user_id' => $sub->user_id,
                'subscription_plan_id' => $sub->subscription_plan_id,
                'action' => 'resumed',
                'old_expiration_date' => $sub->expiration_date,
                'new_expiration_date' => $sub->expiration_date,
                'performed_by' => $admin->id,
                'notes' => 'Resumed by Admin',
            ]);

            $this->notify(
                $sub->user_id,
                $sub->id,
                'subscription_resumed',
                'Subscription Resumed',
                "Your {$sub->plan->name} subscription has been reactivated."
            );

            $this->auditService->log(
                'subscription',
                'resume_subscription',
                "Resumed subscription {$sub->subscription_code}",
                $sub,
                ['status' => $oldStatus],
                ['status' => 'active'],
                $admin->id
            );

            return $sub->fresh();
        });
    }

    public function expireElapsedSubscriptions(): int
    {
        $elapsed = UserSubscription::where('status', 'active')
            ->whereNotNull('expiration_date')
            ->where('expiration_date', '<=', now())
            ->get();

        foreach ($elapsed as $sub) {
            $this->markExpired($sub);
        }

        return $elapsed->count();
    }

    public function sendExpiringSoonNotifications(int $withinDays = 3): int
    {
        $subs = UserSubscription::with('plan')
            ->where('status', 'active')
            ->whereBetween('expiration_date', [now(), now()->addDays($withinDays)])
            ->get();

        $sent = 0;
        foreach ($subs as $sub) {
            $alreadyNotified = SubscriptionNotification::where('user_subscription_id', $sub->id)
                ->where('type', 'expiring_soon')
                ->where('created_at', '>=', now()->subDays($withinDays))
                ->exists();

            if (! $alreadyNotified) {
                $this->notify(
                    $sub->user_id,
                    $sub->id,
                    'expiring_soon',
                    'Subscription Expiring Soon',
                    "Your {$sub->plan->name} subscription will expire on {$sub->expiration_date->format('d M Y')}. Renew early to keep uninterrupted task access."
                );
                $sent++;
            }
        }

        return $sent;
    }

    public function notify(
        int $userId,
        ?int $userSubscriptionId,
        string $type,
        string $title,
        string $message
    ): SubscriptionNotification {
        return SubscriptionNotification::create([
            'user_id' => $userId,
            'user_subscription_id' => $userSubscriptionId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    private function markExpired(UserSubscription $sub): void
    {
        $sub->update(['status' => 'expired']);

        SubscriptionHistory::create([
            'user_subscription_id' => $sub->id,
            'user_id' => $sub->user_id,
            'subscription_plan_id' => $sub->subscription_plan_id,
            'action' => 'expired',
            'old_expiration_date' => $sub->expiration_date,
            'new_expiration_date' => $sub->expiration_date,
            'notes' => 'Automatically expired on reaching expiration date',
        ]);

        $this->notify(
            $sub->user_id,
            $sub->id,
            'subscription_expired',
            'Subscription Expired',
            "Your {$sub->plan->name} subscription has expired. Please renew to resume tasks."
        );
    }

    private function generateCode(): string
    {
        return 'SUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }
}
