<?php

namespace App\Modules\Task\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Referral\Models\ReferralCommission;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Services\ClientJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ClientAndLeaderboardApiController extends Controller
{
    public function __construct(
        private readonly ClientJobService $clientJobService
    ) {}

    public function leaderboard(): JsonResponse
    {
        $topFreelancers = TaskSubmission::selectRaw('user_id, SUM(COALESCE(approved_reward, requested_reward)) as total_earned, COUNT(*) as completed_count')
            ->where('status', 'approved')
            ->groupBy('user_id')
            ->orderByDesc('total_earned')
            ->limit(10)
            ->with('user:id,name,avatar')
            ->get()
            ->values()
            ->map(fn ($row, $idx) => [
                'rank' => $idx + 1,
                'name' => $row->user?->name ?? 'User',
                'avatar_url' => $row->user?->avatar_url,
                'earned' => round((float) $row->total_earned, 2),
                'completed_count' => (int) $row->completed_count,
            ]);

        $topClients = User::where('role', 'user')
            ->where('client_total_spent', '>', 0)
            ->orderByDesc('client_total_spent')
            ->limit(10)
            ->get(['id', 'name', 'avatar', 'client_total_spent'])
            ->values()
            ->map(fn ($u, $idx) => [
                'rank' => $idx + 1,
                'name' => $u->name,
                'avatar_url' => $u->avatar_url,
                'spent' => round((float) $u->client_total_spent, 2),
            ]);

        $topReferrers = ReferralCommission::selectRaw('beneficiary_user_id, SUM(commission_amount) as total_earned, COUNT(*) as commission_count')
            ->whereIn('status', ['approved', 'paid'])
            ->groupBy('beneficiary_user_id')
            ->orderByDesc('total_earned')
            ->limit(10)
            ->with('beneficiary:id,name,avatar')
            ->get()
            ->values()
            ->map(fn ($row, $idx) => [
                'rank' => $idx + 1,
                'name' => $row->beneficiary?->name ?? 'User',
                'avatar_url' => $row->beneficiary?->avatar_url,
                'earned' => round((float) $row->total_earned, 2),
                'commission_count' => (int) $row->commission_count,
            ]);

        return response()->json([
            'top_freelancers' => $topFreelancers,
            'top_clients' => $topClients,
            'top_referrers' => $topReferrers,
        ]);
    }

    public function clientDashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $jobsQuery = Task::where('client_user_id', $user->id);
        $jobIds = (clone $jobsQuery)->pluck('id');

        $totalJobs = (clone $jobsQuery)->count();
        $activeJobs = (clone $jobsQuery)->where('status', 'active')->where('approval_status', 'approved')->count();
        $pendingAdminJobs = (clone $jobsQuery)->where('approval_status', 'pending_admin')->count();
        $totalSubmissions = TaskSubmission::whereIn('task_id', $jobIds)->count();
        $approvedSubmissions = TaskSubmission::whereIn('task_id', $jobIds)->where('status', 'approved')->count();
        $pendingReviews = TaskSubmission::whereIn('task_id', $jobIds)->whereIn('status', ['pending', 'under_review'])->count();

        return response()->json([
            'available_balance' => (float) $user->wallet_balance,
            'locked_in_jobs' => (float) $user->client_locked_balance,
            'total_spent' => (float) $user->client_total_spent,
            'max_active_jobs' => (int) ($user->client_max_active_jobs ?: 5),
            'active_jobs' => $activeJobs,
            'pending_admin_jobs' => $pendingAdminJobs,
            'pending_reviews' => $pendingReviews,
            'total_jobs' => $totalJobs,
            'total_submissions' => $totalSubmissions,
            'completion_rate' => $totalSubmissions > 0 ? round(($approvedSubmissions / $totalSubmissions) * 100) : 0,
        ]);
    }

    public function jobMeta(): JsonResponse
    {
        $categories = TaskCategory::where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'subcategories']);

        return response()->json([
            'categories' => $categories,
            'country_zones' => ClientJobService::countryZones(),
        ]);
    }

    public function myJobs(Request $request): JsonResponse
    {
        $jobs = Task::with('category:id,name')
            ->withCount(['submissions', 'submissions as approved_submissions_count' => fn ($q) => $q->where('status', 'approved')])
            ->where('client_user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json(['jobs' => $jobs]);
    }

    public function postJob(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'location_type' => ['required', 'in:international,specific'],
            'target_countries' => ['nullable', 'array'],
            'task_category_id' => ['required', 'exists:task_categories,id'],
            'subcategory_name' => ['nullable', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'instructions' => ['required', 'string', 'max:3000'],
            'reference_url' => ['nullable', 'url', 'max:2048'],
            'worker_limit' => ['required', 'integer', 'min:1', 'max:10000'],
            'reward_amount' => ['required', 'numeric', 'min:1'],
            'required_stay_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'proof_requirements' => ['nullable', 'array'],
        ]);

        try {
            $task = $this->clientJobService->postClientJob($request->user(), $validated);

            return response()->json([
                'message' => "Job '{$task->title}' submitted! Budget ৳{$task->total_budget} locked pending Admin approval.",
                'job' => $task,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
