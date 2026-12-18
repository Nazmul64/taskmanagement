<?php

namespace App\Modules\Referral\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Referral\Models\ReferralAuditLog;
use App\Modules\Referral\Models\ReferralCommission;
use App\Modules\Referral\Models\ReferralCommissionLevel;
use App\Modules\Referral\Models\ReferralCommissionRule;
use App\Modules\Referral\Models\ReferralRelationship;
use App\Modules\Referral\Models\ReferralSetting;
use App\Modules\Referral\Services\ReferralCommissionService;
use App\Modules\Referral\Services\ReferralService;
use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReferralAdminController extends Controller
{
    public function __construct(
        private readonly ReferralCommissionService $commissionService,
        private readonly ReferralService $referralService
    ) {}

    public function dashboard(): View
    {
        $stats = [
            'total_referral_users' => User::whereNotNull('referred_by_user_id')->count(),
            'total_relationships' => ReferralRelationship::count(),
            'total_commissions_generated' => (float) ReferralCommission::sum('commission_amount'),
            'pending_commissions' => (float) ReferralCommission::where('status', 'pending')->sum('commission_amount'),
            'pending_count' => ReferralCommission::where('status', 'pending')->count(),
            'approved_commissions' => (float) ReferralCommission::whereIn('status', ['approved', 'paid'])->sum('commission_amount'),
            'reversed_commissions' => (float) ReferralCommission::where('status', 'reversed')->sum('commission_amount'),
            'fraud_flagged_count' => ReferralCommission::where('is_flagged_fraud', true)->count(),
        ];

        $levelBreakdown = ReferralCommission::selectRaw('level_number, COUNT(*) as total_count, SUM(commission_amount) as total_amount, SUM(CASE WHEN status = "approved" THEN commission_amount ELSE 0 END) as approved_amount')
            ->groupBy('level_number')
            ->orderBy('level_number')
            ->get();

        $recentCommissions = ReferralCommission::with(['beneficiary', 'referredUser', 'plan'])
            ->latest()
            ->limit(15)
            ->get();

        $recentAudits = ReferralAuditLog::with('actor')->latest()->limit(15)->get();

        return view('admin.referrals.dashboard', compact('stats', 'levelBreakdown', 'recentCommissions', 'recentAudits'));
    }

    public function settings(): View
    {
        $settings = ReferralSetting::current();
        $levels = ReferralCommissionLevel::orderBy('level_number')->get();
        $plans = SubscriptionPlan::where('status', 'active')->orderBy('display_order')->get();
        $packageRules = ReferralCommissionRule::all()->groupBy('subscription_plan_id');

        return view('admin.referrals.settings', compact('settings', 'levels', 'plans', 'packageRules'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'max_active_levels' => ['required', 'integer', 'min:1', 'max:20'],
            'attribution_validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'commission_hold_days' => ['required', 'integer', 'min:0', 'max:90'],
            'max_total_commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_referral_withdrawal' => ['required', 'numeric', 'min:0'],
            'max_referral_withdrawal' => ['required', 'numeric', 'min:0'],
            'referral_withdrawal_fee_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'daily_withdrawal_limit' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $settings = ReferralSetting::current();
        $settings->update(array_merge($validated, [
            'is_enabled' => $request->boolean('is_enabled'),
            'auto_approve_commissions' => $request->boolean('auto_approve_commissions'),
            'package_wise_commission_enabled' => $request->boolean('package_wise_commission_enabled'),
        ]));

        $this->referralService->audit(
            $request->user()->id,
            'settings_updated',
            'Updated global referral settings (applies only to new subscription payments)',
            $validated,
            $request->ip()
        );

        return back()->with('success', 'Referral settings updated! Existing commissions remain unchanged; new rules apply to future purchases.');
    }

    public function storeLevel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'level_number' => ['required', 'integer', 'min:1', 'max:20'],
            'level_name' => ['required', 'string', 'max:100'],
            'commission_type' => ['required', 'in:percentage,fixed'],
            'commission_value' => ['required', 'numeric', 'min:0'],
            'calculation_basis' => ['required', 'in:net_amount,gross_amount'],
            'min_purchase_amount' => ['nullable', 'numeric', 'min:0'],
            'max_commission_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        ReferralCommissionLevel::updateOrCreate(
            ['level_number' => $validated['level_number']],
            [
                'level_name' => $validated['level_name'],
                'commission_type' => $validated['commission_type'],
                'commission_value' => $validated['commission_value'],
                'calculation_basis' => $validated['calculation_basis'],
                'min_purchase_amount' => $validated['min_purchase_amount'] ?? 0,
                'max_commission_amount' => $validated['max_commission_amount'] ?: null,
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        $this->referralService->audit(
            $request->user()->id,
            'level_saved',
            "Saved referral commission Level {$validated['level_number']} ({$validated['commission_type']}: {$validated['commission_value']})",
            $validated,
            $request->ip()
        );

        return back()->with('success', "Level {$validated['level_number']} saved successfully.");
    }

    public function toggleLevel(ReferralCommissionLevel $level): RedirectResponse
    {
        $level->update(['is_active' => ! $level->is_active]);

        return back()->with('success', "Level {$level->level_number} status toggled.");
    }

    public function destroyLevel(ReferralCommissionLevel $level): RedirectResponse
    {
        $num = $level->level_number;
        $level->delete();

        return back()->with('success', "Level {$num} deleted.");
    }

    public function storePackageRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'level_number' => ['required', 'integer', 'min:1', 'max:20'],
            'commission_type' => ['required', 'in:percentage,fixed'],
            'commission_value' => ['required', 'numeric', 'min:0'],
            'min_purchase_amount' => ['nullable', 'numeric', 'min:0'],
            'max_commission_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        ReferralCommissionRule::updateOrCreate(
            [
                'subscription_plan_id' => $validated['subscription_plan_id'],
                'level_number' => $validated['level_number'],
            ],
            [
                'commission_type' => $validated['commission_type'],
                'commission_value' => $validated['commission_value'],
                'min_purchase_amount' => $validated['min_purchase_amount'] ?? 0,
                'max_commission_amount' => $validated['max_commission_amount'] ?: null,
                'is_active' => true,
            ]
        );

        return back()->with('success', 'Package-wise commission rule saved!');
    }

    public function destroyPackageRule(ReferralCommissionRule $rule): RedirectResponse
    {
        $rule->delete();

        return back()->with('success', 'Package-wise commission rule removed (will fallback to global level rule).');
    }

    public function commissions(Request $request): View
    {
        $status = $request->query('status', 'all');
        $level = $request->query('level');
        $from = $request->query('from');
        $to = $request->query('to');
        $search = trim((string) $request->query('search', ''));

        $commissions = ReferralCommission::with(['beneficiary', 'referredUser', 'plan', 'subscriptionPayment'])
            ->when($status === 'fraud', fn ($q) => $q->where('is_flagged_fraud', true))
            ->when(! in_array($status, ['all', 'fraud'], true), fn ($q) => $q->where('status', $status))
            ->when($level, fn ($q) => $q->where('level_number', (int) $level))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->when($search !== '', function ($q) use ($search) {
                $q->where('commission_code', 'like', "%{$search}%")
                    ->orWhereHas('beneficiary', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('referredUser', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.referrals.commissions', compact('commissions', 'status', 'level', 'from', 'to', 'search'));
    }

    public function exportCommissionsCsv(Request $request): StreamedResponse
    {
        $status = $request->query('status', 'all');
        $rows = ReferralCommission::with(['beneficiary', 'referredUser', 'plan'])
            ->when($status === 'fraud', fn ($q) => $q->where('is_flagged_fraud', true))
            ->when(! in_array($status, ['all', 'fraud'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Commission Code', 'Beneficiary', 'Referred Buyer', 'Package', 'Level',
                'Type', 'Rate', 'Purchase Amount (BDT)', 'Commission (BDT)', 'Status',
                'Fraud Flag', 'Created At', 'Approved At',
            ]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->commission_code,
                    $r->beneficiary?->name ?? 'N/A',
                    $r->referredUser?->name ?? 'N/A',
                    $r->plan?->name ?? 'N/A',
                    'Level '.$r->level_number,
                    $r->commission_type,
                    $r->commission_rate,
                    $r->purchase_amount,
                    $r->commission_amount,
                    $r->status,
                    $r->is_flagged_fraud ? 'FLAGGED' : 'Clean',
                    $r->created_at?->format('Y-m-d H:i:s'),
                    $r->approved_at?->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($out);
        }, 'referral_commissions_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function approveCommission(Request $request, ReferralCommission $commission): RedirectResponse
    {
        try {
            $this->commissionService->approveCommission($commission, $request->user());

            return back()->with('success', "Commission {$commission->commission_code} approved and credited to user's Referral Wallet!");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectCommission(Request $request, ReferralCommission $commission): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $this->commissionService->rejectCommission($commission, $request->user(), $validated['reason']);

            return back()->with('success', "Commission {$commission->commission_code} rejected.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reverseCommission(Request $request, ReferralCommission $commission): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $this->commissionService->reverseCommission($commission, $request->user(), $validated['reason']);

            return back()->with('success', "Commission {$commission->commission_code} reversed and recorded in audit log.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function users(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $users = User::where('role', 'user')
            ->with(['referrer', 'referralCodeRecord'])
            ->withCount('directReferrals')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('referral_code', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.referrals.users', compact('users', 'search'));
    }

    public function toggleUserReferralSuspension(Request $request, User $user): RedirectResponse
    {
        $user->update(['referral_suspended' => ! $user->referral_suspended]);

        $this->referralService->audit(
            $request->user()->id,
            $user->referral_suspended ? 'user_referral_suspended' : 'user_referral_unsuspended',
            "Admin updated referral suspension for user #{$user->id} ({$user->email})",
            ['user_id' => $user->id, 'suspended' => $user->referral_suspended],
            $request->ip()
        );

        return back()->with('success', "Referral status updated for {$user->name}.");
    }
}
