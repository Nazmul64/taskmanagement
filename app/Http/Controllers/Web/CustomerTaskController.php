<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskAllocation;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Services\ClientJobService;
use App\Modules\Task\Services\TaskAllocationService;
use App\Modules\Task\Services\TaskService;
use App\Modules\Task\Services\TaskSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CustomerTaskController extends Controller
{
    public function __construct(
        private readonly TaskAllocationService $allocationService,
        private readonly TaskSubmissionService $submissionService,
        private readonly TaskService $taskService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $slotSummary = $this->allocationService->getDailySlotSummary($user);
        $sub = $slotSummary['subscription'];

        $categories = TaskCategory::where('is_active', true)
            ->orderBy('display_order')
            ->get();

        $selectedCategoryId = $request->filled('category_id') ? $request->integer('category_id') : null;
        $selectedLocation = trim((string) $request->query('location', 'anywhere'));

        $completedTaskIds = TaskSubmission::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'under_review', 'approved', 'resubmission_required'])
            ->pluck('task_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
        $remainingLimit = max(1, (int) ($slotSummary['remaining_today'] ?? $slotSummary['daily_limit'] ?? 3));

        if ($slotSummary['is_locked'] ?? false) {
            $tasks = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
        } else {
            $isFreeTrial = ! ($slotSummary['has_active_subscription'] ?? false);
            $taskCollection = Task::with(['category', 'client:id,name,avatar', 'creator:id,name,avatar'])
                ->withCount(['submissions as active_submissions_count' => fn ($q) => $q->whereIn('status', ['pending', 'under_review', 'approved'])])
                ->where('status', 'active')
                ->when(! empty($completedTaskIds), fn ($q) => $q->whereNotIn('id', $completedTaskIds))
                ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', now()))
                ->where(fn ($q) => $q->whereNull('expiration_date')->orWhere('expiration_date', '>', now()))
                ->when(! $isFreeTrial, function ($q) use ($slotSummary) {
                    $q->where(function ($pq) use ($slotSummary) {
                        $pq->whereNull('subscription_plan_id');
                        $activePlanIds = $slotSummary['active_plan_ids'] ?? [];
                        if (! empty($activePlanIds)) {
                            $pq->orWhereIn('subscription_plan_id', $activePlanIds);
                        }
                    });
                })
                ->when($selectedCategoryId, fn ($q) => $q->where('task_category_id', $selectedCategoryId))
                ->when($selectedLocation !== '' && $selectedLocation !== 'anywhere', function ($q) use ($selectedLocation) {
                    if ($selectedLocation === 'international') {
                        $q->where('location_type', 'international');
                    } else {
                        $q->where(function ($lq) use ($selectedLocation) {
                            $lq->where('location_type', 'international')
                                ->orWhereJsonContains('target_countries', $selectedLocation);
                        });
                    }
                })
                ->when($isFreeTrial, fn ($q) => $q->orderByRaw('CASE WHEN subscription_plan_id IS NULL THEN 0 ELSE 1 END'))
                ->orderBy('display_order')
                ->orderBy('id')
                ->limit($remainingLimit)
                ->get()
                ->map(function (Task $task) use ($sub) {
                    $task->dynamic_reward = $sub
                        ? $this->taskService->calculateRewardForUser($task, $sub)
                        : (float) $task->reward_amount;
                    $task->submitted_today = false;

                    return $task;
                });

            $tasks = new \Illuminate\Pagination\LengthAwarePaginator(
                $taskCollection,
                $taskCollection->count(),
                max(15, $remainingLimit),
                1,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        $countryZones = ClientJobService::countryZones();

        return view('customer.tasks.index', compact(
            'slotSummary',
            'categories',
            'selectedCategoryId',
            'selectedLocation',
            'countryZones',
            'tasks'
        ));
    }

    public function show(Request $request, Task $task): View
    {
        $user = $request->user();
        $slotSummary = $this->allocationService->getDailySlotSummary($user);
        $sub = $slotSummary['subscription'];

        $isFreeTrialAllowed = ! ($slotSummary['has_active_subscription'] ?? false) && (($slotSummary['free_trial_remaining'] ?? 0) > 0);
        if (! $isFreeTrialAllowed && $task->subscription_plan_id !== null && ! in_array((int) $task->subscription_plan_id, $slotSummary['active_plan_ids'] ?? [], true)) {
            abort(403, 'This task belongs to another subscription package.');
        }

        $allocation = TaskAllocation::where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->whereDate('allocation_date', today())
            ->first();

        $todaySubmission = TaskSubmission::with('evidences')
            ->where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->whereIn('status', ['pending', 'under_review', 'approved', 'resubmission_required'])
            ->latest('submitted_at')
            ->first();

        $dynamicReward = $sub
            ? $this->taskService->calculateRewardForUser($task, $sub)
            : (float) $task->reward_amount;

        $elapsedSeconds = 0;
        if ($allocation && $allocation->started_at) {
            $elapsedSeconds = (int) $allocation->started_at->diffInSeconds(now());
        }

        $detectedPlatform = $this->allocationService->detectPlatform($task->reference_url);
        $youtubeVideoId = null;
        if ($detectedPlatform === 'youtube' && $task->reference_url) {
            if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{11})/', $task->reference_url, $m)) {
                $youtubeVideoId = $m[1];
            }
        }

        return view('customer.tasks.show', compact(
            'task',
            'slotSummary',
            'allocation',
            'todaySubmission',
            'dynamicReward',
            'elapsedSeconds',
            'detectedPlatform',
            'youtubeVideoId'
        ));
    }

    public function start(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        try {
            $allocation = $this->allocationService->startTask($request->user(), $task);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Task session started.',
                    'allocation' => [
                        'id' => $allocation->id,
                        'status' => $allocation->status,
                        'started_at' => $allocation->started_at?->toIso8601String(),
                        'visit_token' => $allocation->visit_token,
                        'required_stay_seconds' => $task->required_stay_seconds,
                    ],
                ]);
            }

            return redirect()
                ->route('customer.tasks.show', $task)
                ->with('success', 'Task timer started! Follow the instructions and upload your proof when ready.');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    public function adClick(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        try {
            $allocation = $this->allocationService->recordAdClick($request->user(), $task);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Ad click verified! You can now upload your screenshot or claim reward.',
                    'ad_clicked_at' => $allocation->ad_clicked_at?->toIso8601String(),
                ]);
            }

            return redirect()
                ->route('customer.tasks.show', $task)
                ->with('success', 'Sponsored Ad click verified! Now upload your screenshot or claim your reward.');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    public function submit(Request $request, Task $task): RedirectResponse
    {
        $request->validate([
            'user_notes' => ['nullable', 'string', 'max:1000'],
            'visit_token' => ['nullable', 'string', 'max:100'],
            'evidences' => ['nullable', 'array'],
            'evidences.*' => ['file'],
            'evidence' => ['nullable', 'file'],
        ]);

        $files = [];
        if ($request->hasFile('evidences')) {
            $files = $request->file('evidences');
        } elseif ($request->hasFile('evidence')) {
            $files = [$request->file('evidence')];
        }

        try {
            $submission = $this->submissionService->submitTask(
                $request->user(),
                $task,
                $files,
                $request->input('user_notes'),
                $request->input('visit_token')
            );

            $message = $submission->status === 'approved'
                ? 'Task verified and reward credited to your wallet!'
                : 'Task submitted successfully! Your screenshot/evidence is now in Admin Review.';

            return redirect()
                ->route('customer.submissions.index')
                ->with('success', $message);
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }
}
