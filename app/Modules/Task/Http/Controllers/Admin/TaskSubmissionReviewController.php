<?php

namespace App\Modules\Task\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Services\TaskVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class TaskSubmissionReviewController extends Controller
{
    public function __construct(
        private readonly TaskVerificationService $verificationService
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');

        $submissions = TaskSubmission::with(['user', 'task.category', 'evidences'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status IN ('pending', 'under_review', 'resubmission_required') THEN 0 WHEN status = 'rejected' THEN 1 ELSE 2 END")
            ->latest('submitted_at')
            ->paginate(25)
            ->withQueryString();

        $pendingCount = TaskSubmission::whereIn('status', ['pending', 'under_review'])->count();
        $approvedCount = TaskSubmission::where('status', 'approved')->count();

        return view('admin.submissions.index', compact('submissions', 'status', 'pendingCount', 'approvedCount'));
    }

    public function show(TaskSubmission $submission): View
    {
        $submission->load(['user', 'task.category', 'evidences', 'reviews.admin', 'userSubscription.plan']);

        $previousSubmissions = TaskSubmission::with('task')
            ->where('user_id', $submission->user_id)
            ->where('id', '!=', $submission->id)
            ->latest('submitted_at')
            ->limit(10)
            ->get();

        return view('admin.submissions.show', compact('submission', 'previousSubmissions'));
    }

    public function markUnderReview(Request $request, TaskSubmission $submission): RedirectResponse
    {
        try {
            $this->verificationService->markUnderReview($submission, $request->user());

            return back()->with('success', 'Submission marked as Under Review.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approve(Request $request, TaskSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'approved_reward' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $override = isset($validated['approved_reward']) && $validated['approved_reward'] !== ''
                ? (float) $validated['approved_reward']
                : null;

            $this->verificationService->approve($submission, $request->user(), $override, $validated['notes'] ?? null);
            \Illuminate\Support\Facades\Cache::forget('admin_pending_submissions_cnt');

            return back()->with('success', 'Submission approved and reward credited to user wallet!');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, TaskSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $reason = trim((string) ($validated['reason'] ?? '')) ?: 'Rejected by Admin';
            $this->verificationService->reject($submission, $request->user(), $reason);
            \Illuminate\Support\Facades\Cache::forget('admin_pending_submissions_cnt');

            return back()->with('success', 'Submission rejected and user notified.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function bulkDeleteApproved(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'submission_ids' => ['required', 'array', 'min:1'],
            'submission_ids.*' => ['integer'],
        ]);

        $subs = TaskSubmission::with('evidences')
            ->whereIn('id', $validated['submission_ids'])
            ->where('status', 'approved')
            ->get();

        $deleted = 0;
        foreach ($subs as $sub) {
            foreach ($sub->evidences as $ev) {
                if ($ev->file_path) {
                    $pub = public_path($ev->file_path);
                    $sto = storage_path('app/public/'.$ev->file_path);
                    if (is_file($pub)) {
                        @unlink($pub);
                    } elseif (is_file($sto)) {
                        @unlink($sto);
                    }
                }
            }
            $sub->evidences()->delete();
            $sub->reviews()->delete();
            $sub->delete();
            $deleted++;
        }

        \Illuminate\Support\Facades\Cache::forget('admin_pending_submissions_cnt');

        return back()->with('success', "{$deleted} approved submission(s) permanently deleted.");
    }

    public function requestResubmission(Request $request, TaskSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->verificationService->requestResubmission($submission, $request->user(), $validated['reason']);

            return back()->with('success', 'Resubmission requested and user notified.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
