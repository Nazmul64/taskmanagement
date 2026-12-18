<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Referral\Models\ReferralCommission;
use App\Modules\Referral\Models\ReferralCommissionLevel;
use App\Modules\Referral\Models\ReferralSetting;
use App\Modules\Referral\Services\ReferralNetworkService;
use App\Modules\Referral\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerReferralController extends Controller
{
    public function __construct(
        private readonly ReferralService $referralService,
        private readonly ReferralNetworkService $networkService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $links = $this->referralService->getReferralLinks($user);
        $settings = ReferralSetting::current();
        $maxLevels = (int) $settings->max_active_levels;
        $network = $this->networkService->getDownlineByLevel($user, $maxLevels);
        $tree = $this->networkService->getReferralTree($user, $maxLevels);

        $totalNetwork = 0;
        $totalPurchases = 0;
        foreach ($network as $members) {
            $totalNetwork += count($members);
            foreach ($members as $m) {
                $totalPurchases += (int) $m['verified_purchases'];
            }
        }

        $baseQuery = ReferralCommission::where('beneficiary_user_id', $user->id);
        $pendingCommission = (float) (clone $baseQuery)->where('status', 'pending')->sum('commission_amount');
        $approvedCommission = (float) (clone $baseQuery)->whereIn('status', ['approved', 'paid'])->sum('commission_amount');

        $levels = ReferralCommissionLevel::where('is_active', true)
            ->where('level_number', '<=', (int) $settings->max_active_levels)
            ->orderBy('level_number')
            ->get();

        $commissions = ReferralCommission::with(['referredUser:id,name', 'plan:id,name'])
            ->where('beneficiary_user_id', $user->id)
            ->latest()
            ->paginate(20);

        return view('customer.referral.index', compact(
            'user',
            'links',
            'settings',
            'network',
            'tree',
            'totalNetwork',
            'totalPurchases',
            'pendingCommission',
            'approvedCommission',
            'levels',
            'commissions'
        ));
    }
}
