<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Services\ClientJobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ClientPortalController extends Controller
{
    public function __construct(
        private readonly ClientJobService $clientJobService
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $jobsQuery = Task::where('client_user_id', $user->id);

        $totalJobs = (clone $jobsQuery)->count();
        $activeJobs = (clone $jobsQuery)->where('status', 'active')->where('approval_status', 'approved')->count();
        $pendingAdminJobs = (clone $jobsQuery)->where('approval_status', 'pending_admin')->count();
        $expiringSoon = (clone $jobsQuery)
            ->where('status', 'active')
            ->whereNotNull('expiration_date')
            ->whereBetween('expiration_date', [now(), now()->addDays(3)])
            ->count();

        $jobIds = (clone $jobsQuery)->pluck('id');
        $totalSubmissions = TaskSubmission::whereIn('task_id', $jobIds)->count();
        $approvedSubmissions = TaskSubmission::whereIn('task_id', $jobIds)->where('status', 'approved')->count();
        $pendingReviews = TaskSubmission::whereIn('task_id', $jobIds)->whereIn('status', ['pending', 'under_review'])->count();
        $completionRate = $totalSubmissions > 0 ? round(($approvedSubmissions / $totalSubmissions) * 100) : 0;
        $avgCost = $totalJobs > 0 ? round(((float) (clone $jobsQuery)->sum('total_budget')) / $totalJobs, 2) : 0;

        $recentJobs = Task::with('category')
            ->withCount('submissions')
            ->where('client_user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('customer.client.dashboard', compact(
            'user',
            'totalJobs',
            'activeJobs',
            'pendingAdminJobs',
            'expiringSoon',
            'totalSubmissions',
            'pendingReviews',
            'completionRate',
            'avgCost',
            'recentJobs'
        ));
    }

    public function jobs(Request $request): View
    {
        $jobs = Task::with('category')
            ->withCount(['submissions', 'submissions as approved_submissions_count' => fn ($q) => $q->where('status', 'approved')])
            ->where('client_user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return view('customer.client.jobs', compact('jobs'));
    }

    public function create(Request $request): View
    {
        $categories = TaskCategory::where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();
        $countryZones = ClientJobService::countryZones();
        $user = $request->user();

        $activeJobsCount = Task::where('client_user_id', $user->id)
            ->whereIn('approval_status', ['pending_admin', 'approved'])
            ->whereIn('status', ['draft', 'active'])
            ->count();

        return view('customer.client.create_job', compact('categories', 'countryZones', 'user', 'activeJobsCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'location_type' => ['required', 'in:international,specific'],
            'target_countries' => ['nullable', 'array'],
            'target_countries.*' => ['string', 'max:80'],
            'task_category_id' => ['required', 'exists:task_categories,id'],
            'subcategory_name' => ['nullable', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'instructions' => ['required', 'string', 'max:3000'],
            'reference_url' => ['nullable', 'url', 'max:2048'],
            'worker_limit' => ['required', 'integer', 'min:1', 'max:10000'],
            'reward_amount' => ['required', 'numeric', 'min:1'],
            'required_stay_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'proof_types' => ['nullable', 'array'],
            'proof_labels' => ['nullable', 'array'],
        ]);

        $proofs = [];
        $types = $request->input('proof_types', []);
        $labels = $request->input('proof_labels', []);
        foreach ($labels as $idx => $lbl) {
            $cleanLbl = trim((string) $lbl);
            if ($cleanLbl !== '') {
                $proofs[] = [
                    'type' => ($types[$idx] ?? 'screenshot') === 'text' ? 'text' : 'screenshot',
                    'label' => $cleanLbl,
                ];
            }
        }
        $validated['proof_requirements'] = ! empty($proofs) ? $proofs : [['type' => 'screenshot', 'label' => 'Proof screenshot']];

        try {
            $task = $this->clientJobService->postClientJob($request->user(), $validated);

            return redirect()
                ->route('customer.client.jobs')
                ->with('success', "Job '{$task->title}' posted! Budget ৳{$task->total_budget} locked. Waiting for Admin approval to go live.");
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
