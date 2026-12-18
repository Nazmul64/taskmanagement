<?php

namespace App\Modules\Referral\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Referral\Models\ReferralCommission;
use App\Modules\Referral\Models\ReferralCommissionLevel;
use App\Modules\Referral\Models\ReferralSetting;
use App\Modules\Referral\Services\ReferralNetworkService;
use App\Modules\Referral\Services\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralApiController extends Controller
{
    public function __construct(
        private readonly ReferralService $referralService,
        private readonly ReferralNetworkService $networkService
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $links = $this->referralService->getReferralLinks($user);
        $settings = ReferralSetting::current();
        $network = $this->networkService->getDownlineByLevel($user, (int) $settings->max_active_levels);

        $levelCounts = [];
        $totalNetwork = 0;
        $totalSuccessfulPurchases = 0;
        foreach ($network as $lvl => $members) {
            $levelCounts['level_'.$lvl] = count($members);
            $totalNetwork += count($members);
            foreach ($members as $m) {
                $totalSuccessfulPurchases += (int) $m['verified_purchases'];
            }
        }

        $commissionsQuery = ReferralCommission::where('beneficiary_user_id', $user->id);
        $pending = (float) (clone $commissionsQuery)->where('status', 'pending')->sum('commission_amount');
        $approved = (float) (clone $commissionsQuery)->whereIn('status', ['approved', 'paid'])->sum('commission_amount');

        $levelEarnings = ReferralCommission::where('beneficiary_user_id', $user->id)
            ->whereIn('status', ['pending', 'approved', 'paid'])
            ->selectRaw('level_number, SUM(commission_amount) as total_amount, COUNT(*) as count')
            ->groupBy('level_number')
            ->orderBy('level_number')
            ->get();

        $levels = ReferralCommissionLevel::where('is_active', true)
            ->where('level_number', '<=', (int) $settings->max_active_levels)
            ->orderBy('level_number')
            ->get();

        return response()->json([
            'is_enabled' => (bool) $settings->is_enabled,
            'referral_code' => $links['code'],
            'web_link' => $links['web_link'],
            'app_link' => $links['app_link'],
            'total_direct_referrals' => count($network[1] ?? []),
            'total_network_referrals' => $totalNetwork,
            'level_counts' => $levelCounts,
            'total_successful_purchases' => $totalSuccessfulPurchases,
            'pending_commission' => round($pending, 2),
            'approved_commission' => round($approved, 2),
            'available_referral_earnings' => (float) $user->referral_balance,
            'total_referral_earnings' => round($approved, 2),
            'level_earnings' => $levelEarnings,
            'active_levels' => $levels,
        ]);
    }

    public function code(Request $request): JsonResponse
    {
        $links = $this->referralService->getReferralLinks($request->user());

        return response()->json(['referral_code' => $links['code']]);
    }

    public function link(Request $request): JsonResponse
    {
        return response()->json($this->referralService->getReferralLinks($request->user()));
    }

    public function network(Request $request): JsonResponse
    {
        $settings = ReferralSetting::current();
        $maxLevels = (int) $settings->max_active_levels;
        $network = $this->networkService->getDownlineByLevel($request->user(), $maxLevels);
        $tree = $this->networkService->getReferralTree($request->user(), $maxLevels);

        return response()->json([
            'max_active_levels' => $maxLevels,
            'network' => $network,
            'tree' => $tree,
        ]);
    }

    public function commissions(Request $request): JsonResponse
    {
        $commissions = ReferralCommission::with(['referredUser:id,name', 'plan:id,name'])
            ->where('beneficiary_user_id', $request->user()->id)
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (ReferralCommission $c) => [
                'id' => $c->id,
                'commission_code' => $c->commission_code,
                'referred_member' => $c->referredUser?->name ? explode(' ', trim($c->referredUser->name))[0] : 'Member',
                'package_name' => $c->plan?->name,
                'level_number' => $c->level_number,
                'commission_type' => $c->commission_type,
                'commission_rate' => (float) $c->commission_rate,
                'purchase_amount' => (float) $c->purchase_amount,
                'commission_amount' => (float) $c->commission_amount,
                'status' => $c->status,
                'created_at' => $c->created_at?->toIso8601String(),
                'approved_at' => $c->approved_at?->toIso8601String(),
            ]);

        return response()->json(['commissions' => $commissions]);
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $base = ReferralCommission::where('beneficiary_user_id', $user->id);

        return response()->json([
            'pending' => round((float) (clone $base)->where('status', 'pending')->sum('commission_amount'), 2),
            'approved' => round((float) (clone $base)->whereIn('status', ['approved', 'paid'])->sum('commission_amount'), 2),
            'rejected' => round((float) (clone $base)->where('status', 'rejected')->sum('commission_amount'), 2),
            'reversed' => round((float) (clone $base)->where('status', 'reversed')->sum('commission_amount'), 2),
            'available_referral_balance' => (float) $user->referral_balance,
        ]);
    }

    public function levels(): JsonResponse
    {
        $settings = ReferralSetting::current();
        $levels = ReferralCommissionLevel::where('is_active', true)
            ->where('level_number', '<=', (int) $settings->max_active_levels)
            ->orderBy('level_number')
            ->get();

        return response()->json([
            'max_active_levels' => (int) $settings->max_active_levels,
            'levels' => $levels,
        ]);
    }

    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:30']]);
        $record = $this->referralService->validateCode($validated['code'], $request->user());

        if (! $record) {
            return response()->json(['valid' => false, 'message' => 'Invalid or inactive referral code.'], 422);
        }

        return response()->json([
            'valid' => true,
            'code' => $record->code,
            'referrer_name' => explode(' ', trim($record->user->name))[0],
        ]);
    }

    public function share(Request $request): JsonResponse
    {
        $channel = (string) $request->input('channel', 'share');
        $links = $this->referralService->getReferralLinks($request->user());

        $this->referralService->audit(
            $request->user()->id,
            'referral_shared',
            "User #{$request->user()->id} shared referral link via {$channel}",
            ['channel' => $channel, 'code' => $links['code']],
            $request->ip()
        );

        return response()->json([
            'message' => 'Share logged.',
            'links' => $links,
        ]);
    }
}
