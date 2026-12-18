<?php

namespace App\Modules\Referral\Services;

use App\Models\User;
use App\Modules\Referral\Models\ReferralCommission;
use App\Modules\Referral\Models\ReferralRelationship;
use App\Modules\Referral\Models\ReferralSetting;
use App\Modules\Subscription\Models\SubscriptionPayment;

class ReferralNetworkService
{
    /**
     * Builds a nested visual tree (Root A -> Children B -> Grandchildren C...) strictly scoped to $rootUser.
     * Includes each user's avatar_url, privacy-safe name, active package, and commission earned by $rootUser.
     */
    public function getReferralTree(User $rootUser, ?int $maxLevels = null): array
    {
        $limit = $maxLevels ?? max(1, (int) ReferralSetting::current()->max_active_levels);

        $commissionsByChild = ReferralCommission::where('beneficiary_user_id', $rootUser->id)
            ->whereIn('status', ['pending', 'approved', 'paid'])
            ->selectRaw('referred_user_id, SUM(commission_amount) as total_commission')
            ->groupBy('referred_user_id')
            ->pluck('total_commission', 'referred_user_id');

        $visited = [$rootUser->id => true];

        return [
            'user_id' => $rootUser->id,
            'display_name' => $rootUser->name,
            'referral_code' => $rootUser->referral_code,
            'avatar_url' => $rootUser->avatar_url,
            'level' => 0,
            'active_package' => $rootUser->activeSubscription?->plan?->name ?? 'Free Trial',
            'commission_earned' => (float) $rootUser->referral_balance,
            'children' => $this->buildChildrenNodes($rootUser->id, 1, $limit, $visited, $commissionsByChild),
        ];
    }

    private function buildChildrenNodes(int $parentId, int $currentLevel, int $maxLevels, array &$visited, $commissionsByChild): array
    {
        if ($currentLevel > $maxLevels) {
            return [];
        }

        $rels = ReferralRelationship::with(['child.activeSubscription.plan'])
            ->where('parent_user_id', $parentId)
            ->orderBy('attributed_at')
            ->get();

        $nodes = [];
        foreach ($rels as $rel) {
            $child = $rel->child;
            if (! $child || isset($visited[$child->id])) {
                continue;
            }
            $visited[$child->id] = true;

            $nodes[] = [
                'user_id' => $child->id,
                'display_name' => $this->maskName($child->name),
                'referral_code' => $child->referral_code,
                'avatar_url' => $child->avatar_url,
                'level' => $currentLevel,
                'active_package' => $child->activeSubscription?->plan?->name ?? 'Free Trial',
                'commission_earned' => round((float) ($commissionsByChild[$child->id] ?? 0), 2),
                'registered_at' => $child->created_at?->toIso8601String(),
                'children' => $this->buildChildrenNodes($child->id, $currentLevel + 1, $maxLevels, $visited, $commissionsByChild),
            ];
        }

        return $nodes;
    }
    /**
     * Walks UP the referral hierarchy for a buyer (User D -> L1: C, L2: B, L3: A).
     *
     * @return array<int, User> keyed by level_number (1..maxLevels)
     */
    public function getAncestors(User $buyer, ?int $maxLevels = null): array
    {
        $limit = $maxLevels ?? max(1, (int) ReferralSetting::current()->max_active_levels);
        $ancestors = [];
        $visited = [$buyer->id => true];
        $currentUserId = $buyer->referred_by_user_id;

        for ($level = 1; $level <= $limit && $currentUserId; $level++) {
            if (isset($visited[$currentUserId])) {
                break; // Cycle protection
            }

            $parent = User::find($currentUserId);
            if (! $parent) {
                break;
            }

            $visited[$parent->id] = true;
            $ancestors[$level] = $parent;
            $currentUserId = $parent->referred_by_user_id;
        }

        return $ancestors;
    }

    /**
     * Builds the downline network grouped by Level 1, Level 2, ..., Level N.
     * Privacy-safe: never exposes phone numbers or emails to other users!
     */
    public function getDownlineByLevel(User $user, ?int $maxLevels = null): array
    {
        $limit = $maxLevels ?? max(1, (int) ReferralSetting::current()->max_active_levels);
        $levels = [];
        $currentParentIds = [$user->id];
        $seenUserIds = [$user->id => true];

        for ($level = 1; $level <= $limit; $level++) {
            if (empty($currentParentIds)) {
                $levels[$level] = [];
                continue;
            }

            $rels = ReferralRelationship::with(['child.activeSubscription.plan'])
                ->whereIn('parent_user_id', $currentParentIds)
                ->latest('attributed_at')
                ->get();

            $members = [];
            $nextParentIds = [];

            foreach ($rels as $rel) {
                $child = $rel->child;
                if (! $child || isset($seenUserIds[$child->id])) {
                    continue;
                }

                $seenUserIds[$child->id] = true;
                $nextParentIds[] = $child->id;

                $activeSub = $child->activeSubscription;
                $verifiedPurchasesCount = SubscriptionPayment::where('user_id', $child->id)
                    ->where('status', 'verified')
                    ->count();

                $members[] = [
                    'user_id' => $child->id,
                    'display_name' => $this->maskName($child->name),
                    'registered_at' => $child->created_at?->toIso8601String(),
                    'subscription_status' => $activeSub ? 'active' : 'free_trial',
                    'active_package' => $activeSub?->plan?->name,
                    'verified_purchases' => $verifiedPurchasesCount,
                ];
            }

            $levels[$level] = $members;
            $currentParentIds = $nextParentIds;
        }

        return $levels;
    }

    private function maskName(string $name): string
    {
        $trimmed = trim($name);
        if (mb_strlen($trimmed) <= 2) {
            return $trimmed;
        }

        $parts = preg_split('/\s+/', $trimmed);
        $first = $parts[0];
        if (count($parts) > 1) {
            return $first.' '.mb_substr($parts[1], 0, 1).'.';
        }

        return $first;
    }
}
