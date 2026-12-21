<?php

namespace App\Modules\Task\Services;

use App\Models\User;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskAllocation;
use App\Modules\Task\Models\TaskReview;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Models\TaskSubmissionEvidence;
use App\Modules\Wallet\Services\WalletLedgerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TaskSubmissionService
{
    public function __construct(
        private readonly TaskAllocationService $allocationService,
        private readonly TaskService $taskService,
        private readonly WalletLedgerService $walletLedger,
        private readonly SubscriptionEngineService $subscriptionEngine
    ) {}

    /**
     * Submit a task with evidence files (screenshots / PDFs) or timer completion.
     * Supports both active subscribers and 3-task Free Trial users.
     *
     * @param  UploadedFile[]  $files
     */
    public function submitTask(
        User $user,
        Task $task,
        array $files = [],
        ?string $userNotes = null,
        ?string $visitToken = null
    ): TaskSubmission {
        $subscription = $this->allocationService->assertCanClaimTask($user, $task);
        $isFreeTrial = $subscription === null;

        // Validate evidence requirements
        $requiresFile = in_array($task->required_evidence_type, ['screenshot', 'pdf', 'screenshot_or_pdf'], true);
        if ($requiresFile && count($files) === 0) {
            throw new RuntimeException('Evidence screenshot/file upload is required for this task.');
        }

        if (! $task->allow_multiple_evidence && count($files) > 1) {
            throw new RuntimeException('Only a single evidence file is allowed for this task.');
        }

        $this->validateFiles($task, $files);

        // Validate server-side action / timer tracking
        $allocation = TaskAllocation::where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->whereDate('allocation_date', today())
            ->first();

        $platform = $this->allocationService->detectPlatform($task->reference_url);
        $elapsed = 0;

        if ($task->required_stay_seconds > 0) {
            if (! $allocation || ! $allocation->started_at) {
                throw new RuntimeException('You must start the task/watch timer before submitting.');
            }
            if ($visitToken && $allocation->visit_token !== $visitToken) {
                throw new RuntimeException('Invalid visit session token.');
            }

            $elapsed = (int) $allocation->started_at->diffInSeconds(now());
            if ($elapsed < $task->required_stay_seconds) {
                $remaining = $task->required_stay_seconds - $elapsed;
                throw new RuntimeException("Please stay/watch for {$remaining} more seconds before submitting.");
            }
        } elseif ($allocation && $allocation->started_at) {
            $elapsed = (int) $allocation->started_at->diffInSeconds(now());
        }

        // For Facebook / YouTube tasks with a reference URL, require that the user clicked/opened the link via Start Task
        $requiresLinkOpen = in_array($platform, ['facebook', 'youtube'], true) && ! empty($task->reference_url);
        if ($requiresLinkOpen && (! $allocation || ! $allocation->action_opened_at)) {
            throw new RuntimeException('Please click "Open & Start Task" first so the platform can detect your visit before uploading the screenshot.');
        }

        // If the task requires clicking the post-timer Sponsored Ad, verify ad_clicked_at
        if ($task->requires_ad_click && (! $allocation || ! $allocation->ad_clicked_at)) {
            throw new RuntimeException('Please click the Sponsored Ad that appeared after the timer before submitting.');
        }

        $actionVerified = ($allocation !== null && $allocation->action_opened_at !== null)
            && ($task->required_stay_seconds <= 0 || $elapsed >= $task->required_stay_seconds)
            && (! $task->requires_ad_click || $allocation->ad_clicked_at !== null);

        $rewardAmount = $subscription
            ? $this->taskService->calculateRewardForUser($task, $subscription)
            : (float) $task->reward_amount;

        return DB::transaction(function () use (
            $user,
            $task,
            $subscription,
            $isFreeTrial,
            $allocation,
            $files,
            $userNotes,
            $rewardAmount,
            $platform,
            $elapsed,
            $actionVerified
        ) {
            if (! $allocation) {
                $allocation = TaskAllocation::create([
                    'user_id' => $user->id,
                    'task_id' => $task->id,
                    'user_subscription_id' => $subscription?->id,
                    'is_free_trial' => $isFreeTrial,
                    'allocation_date' => today()->toDateString(),
                    'status' => 'submitted',
                    'started_at' => now(),
                    'action_opened_at' => now(),
                    'detected_platform' => $platform,
                    'actual_stay_seconds' => $elapsed,
                ]);
            } else {
                $allocation->update([
                    'status' => 'submitted',
                    'actual_stay_seconds' => $elapsed,
                    'completed_timer_at' => $task->required_stay_seconds > 0 ? now() : $allocation->completed_timer_at,
                ]);
            }

            $autoApprove = $task->verification_method === 'auto_timer'
                && $task->required_evidence_type === 'timer_visit'
                && $task->required_stay_seconds > 0;

            $submission = TaskSubmission::create([
                'submission_code' => 'TSK-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $user->id,
                'task_id' => $task->id,
                'user_subscription_id' => $subscription?->id,
                'is_free_trial' => $isFreeTrial,
                'task_allocation_id' => $allocation->id,
                'status' => $autoApprove ? 'approved' : 'pending',
                'requested_reward' => $rewardAmount,
                'approved_reward' => $autoApprove ? $rewardAmount : null,
                'reward_credited' => false,
                'action_verified' => $actionVerified,
                'actual_stay_seconds' => $elapsed,
                'user_notes' => $userNotes,
                'submitted_at' => now(),
                'reviewed_at' => $autoApprove ? now() : null,
            ]);

            $duplicateCount = $this->storeEvidenceFiles($submission, $files);

            $submission->update([
                'verification_meta' => [
                    'detected_platform' => $platform,
                    'platform_type' => $task->platform_type ?? 'general',
                    'action_opened_at' => $allocation->action_opened_at?->toIso8601String(),
                    'ad_clicked_at' => $allocation->ad_clicked_at?->toIso8601String(),
                    'requires_ad_click' => (bool) $task->requires_ad_click,
                    'required_stay_seconds' => (int) $task->required_stay_seconds,
                    'actual_stay_seconds' => $elapsed,
                    'timer_met' => $task->required_stay_seconds <= 0 || $elapsed >= $task->required_stay_seconds,
                    'duplicate_screenshot_detected' => $duplicateCount > 0,
                    'duplicate_match_count' => $duplicateCount,
                ],
            ]);

            // Auto-timer verified tasks credit immediately; manual screenshot tasks ALWAYS wait for Admin approval
            if ($autoApprove && $rewardAmount > 0) {
                $this->walletLedger->creditTaskReward(
                    $user,
                    $submission->id,
                    $submission->submission_code,
                    $rewardAmount,
                    $task->title
                );

                $submission->update([
                    'reward_credited' => true,
                    'reward_credited_at' => now(),
                ]);

                $allocation->update(['status' => 'completed']);

                TaskReview::create([
                    'task_submission_id' => $submission->id,
                    'admin_id' => null,
                    'action' => 'approved',
                    'previous_status' => 'pending',
                    'new_status' => 'approved',
                    'reason' => "Auto-verified timer stay ({$elapsed}s / {$task->required_stay_seconds}s completed)",
                ]);

                $trialNote = $isFreeTrial
                    ? ' Buy any subscription package to unlock withdrawals.'
                    : '';

                $this->subscriptionEngine->notify(
                    $user->id,
                    $subscription?->id,
                    'task_approved',
                    'Task Completed & Reward Credited!',
                    "Your task '{$task->title}' was verified. {$rewardAmount} BDT has been added to your wallet.{$trialNote}"
                );
            }

            return $submission->load(['task.category', 'evidences']);
        });
    }

    /**
     * Resubmit evidence for a submission marked as 'resubmission_required'.
     *
     * @param  UploadedFile[]  $files
     */
    public function resubmit(
        User $user,
        TaskSubmission $submission,
        array $files,
        ?string $userNotes = null
    ): TaskSubmission {
        if ($submission->user_id !== $user->id) {
            throw new RuntimeException('Unauthorized submission access.');
        }

        if ($submission->status !== 'resubmission_required') {
            throw new RuntimeException('Only submissions marked as Resubmission Required can be resubmitted.');
        }

        $task = $submission->task;
        if (count($files) === 0) {
            throw new RuntimeException('Please upload updated evidence files.');
        }

        $this->validateFiles($task, $files);

        return DB::transaction(function () use ($submission, $files, $userNotes) {
            $duplicateCount = $this->storeEvidenceFiles($submission, $files);

            $meta = $submission->verification_meta ?? [];
            $meta['duplicate_screenshot_detected'] = $duplicateCount > 0;
            $meta['duplicate_match_count'] = $duplicateCount;

            $submission->update([
                'status' => 'pending',
                'user_notes' => $userNotes ?: $submission->user_notes,
                'rejection_reason' => null,
                'verification_meta' => $meta,
                'submitted_at' => now(),
            ]);

            return $submission->fresh(['task.category', 'evidences']);
        });
    }

    /**
     * @param  UploadedFile[]  $files
     */
    private function validateFiles(Task $task, array $files): void
    {
        $maxKb = $task->max_evidence_size_kb ?: 5120;
        $allowedMimes = match ($task->required_evidence_type) {
            'screenshot' => ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'],
            'pdf' => ['application/pdf'],
            default => ['image/jpeg', 'image/png', 'image/jpg', 'image/webp', 'application/pdf'],
        };

        foreach ($files as $file) {
            $mime = $file->getMimeType();
            if (! in_array($mime, $allowedMimes, true)) {
                throw new RuntimeException("Unsupported file type ({$mime}). Allowed: JPG, JPEG, PNG, WEBP, PDF.");
            }
            $sizeKb = (int) ceil($file->getSize() / 1024);
            if ($sizeKb > $maxKb) {
                throw new RuntimeException("File '{$file->getClientOriginalName()}' exceeds max allowed size ({$maxKb} KB).");
            }
        }
    }

    /**
     * Stores evidence files with SHA-256 hash and returns number of duplicate matches found.
     *
     * @param  UploadedFile[]  $files
     */
    private function storeEvidenceFiles(TaskSubmission $submission, array $files): int
    {
        $duplicateMatches = 0;

        foreach ($files as $file) {
            $hash = hash_file('sha256', $file->getRealPath()) ?: null;
            if ($hash && TaskSubmissionEvidence::where('file_hash', $hash)->exists()) {
                $duplicateMatches++;
            }

            $mime = $file->getMimeType() ?: 'application/octet-stream';
            $originalName = $file->getClientOriginalName();
            $sizeKb = max(1, (int) ceil($file->getSize() / 1024));
            $ext = strtolower($file->getClientOriginalExtension() ?: ($mime === 'application/pdf' ? 'pdf' : 'jpg'));
            $relDir = 'uploads/evidences/'.now()->format('Y/m');
            $dir = public_path($relDir);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'ev_'.now()->format('YmdHis').'_'.\Illuminate\Support\Str::random(8).'.'.$ext;
            $file->move($dir, $filename);
            $path = $relDir.'/'.$filename;

            TaskSubmissionEvidence::create([
                'task_submission_id' => $submission->id,
                'file_path' => $path,
                'original_name' => $originalName,
                'mime_type' => $mime,
                'file_size_kb' => $sizeKb,
                'evidence_type' => $mime === 'application/pdf' ? 'pdf' : 'screenshot',
                'file_hash' => $hash,
            ]);
        }

        return $duplicateMatches;
    }
}
