<?php

namespace App\Modules\Subscription\Services;

use App\Modules\Audit\Services\AdminAuditService;
use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionPlanService
{
    public function __construct(
        private readonly AdminAuditService $auditService
    ) {}

    public function create(array $data, array $features = []): SubscriptionPlan
    {
        return DB::transaction(function () use ($data, $features) {
            $data['slug'] = $this->uniqueSlug($data['name']);
            $plan = SubscriptionPlan::create($data);

            $this->syncFeatures($plan, $features);

            $this->auditService->log(
                'subscription',
                'create_plan',
                "Created subscription plan '{$plan->name}' ({$plan->duration_label}, {$plan->price_bdt} BDT, {$plan->daily_task_limit} daily slots)",
                $plan,
                null,
                $plan->toArray()
            );

            return $plan->load('features');
        });
    }

    public function update(SubscriptionPlan $plan, array $data, ?array $features = null): SubscriptionPlan
    {
        return DB::transaction(function () use ($plan, $data, $features) {
            $old = $plan->toArray();

            if (isset($data['name']) && $data['name'] !== $plan->name) {
                $data['slug'] = $this->uniqueSlug($data['name'], $plan->id);
            }

            $plan->update($data);

            if ($features !== null) {
                $this->syncFeatures($plan, $features);
            }

            $this->auditService->log(
                'subscription',
                'update_plan',
                "Updated subscription plan '{$plan->name}'",
                $plan,
                $old,
                $plan->fresh()->toArray()
            );

            return $plan->load('features');
        });
    }

    public function toggleStatus(SubscriptionPlan $plan): SubscriptionPlan
    {
        $oldStatus = $plan->status;
        $plan->status = $plan->status === 'active' ? 'inactive' : 'active';
        $plan->save();

        $this->auditService->log(
            'subscription',
            'toggle_plan_status',
            "Changed plan '{$plan->name}' status from {$oldStatus} to {$plan->status}",
            $plan,
            ['status' => $oldStatus],
            ['status' => $plan->status]
        );

        return $plan;
    }

    public function delete(SubscriptionPlan $plan): string
    {
        $hasTx = $plan->hasTransactions();
        $old = $plan->toArray();

        if ($hasTx) {
            $plan->status = 'inactive';
            $plan->save();
            $plan->delete(); // Soft delete when transactions exist
            $mode = 'soft_deleted';
        } else {
            $plan->forceDelete();
            $mode = 'permanently_deleted';
        }

        $this->auditService->log(
            'subscription',
            'delete_plan',
            "Plan '{$plan->name}' was {$mode}",
            $plan,
            $old,
            ['delete_mode' => $mode]
        );

        return $mode;
    }

    private function syncFeatures(SubscriptionPlan $plan, array $features): void
    {
        $plan->features()->delete();

        $order = 1;
        foreach ($features as $feature) {
            $label = is_array($feature) ? trim((string) ($feature['feature_label'] ?? '')) : trim((string) $feature);
            if ($label === '') {
                continue;
            }
            $rawKey = is_array($feature) ? ($feature['feature_key'] ?? Str::slug($label, '_')) : Str::slug($label, '_');
            $safeKey = Str::limit($rawKey ?: 'feature_'.$order, 60, '');
            $plan->features()->create([
                'feature_key' => $safeKey,
                'feature_label' => Str::limit($label, 240, ''),
                'feature_value' => is_array($feature) ? ($feature['feature_value'] ?? null) : null,
                'sort_order' => $order++,
            ]);
        }
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $counter = 1;

        while (SubscriptionPlan::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
