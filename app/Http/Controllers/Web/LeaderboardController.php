<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Referral\Models\ReferralCommission;
use App\Modules\Task\Models\TaskSubmission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'freelancers');

        $topFreelancers = TaskSubmission::selectRaw('user_id, SUM(COALESCE(approved_reward, requested_reward)) as total_earned, COUNT(*) as completed_count')
            ->where('status', 'approved')
            ->groupBy('user_id')
            ->orderByDesc('total_earned')
            ->limit(10)
            ->with('user:id,name,avatar')
            ->get();

        $topClients = User::where('role', 'user')
            ->where('client_total_spent', '>', 0)
            ->orderByDesc('client_total_spent')
            ->limit(10)
            ->get(['id', 'name', 'avatar', 'client_total_spent']);

        $topReferrers = ReferralCommission::selectRaw('beneficiary_user_id, SUM(commission_amount) as total_earned, COUNT(*) as commission_count')
            ->whereIn('status', ['approved', 'paid'])
            ->groupBy('beneficiary_user_id')
            ->orderByDesc('total_earned')
            ->limit(10)
            ->with('beneficiary:id,name,avatar')
            ->get();

        return view('customer.leaderboard.index', compact('tab', 'topFreelancers', 'topClients', 'topReferrers'));
    }
}
