<?php

namespace App\Modules\Task\Services;

use App\Models\User;
use App\Modules\Audit\Services\AdminAuditService;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Task\Models\TaskReview;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Wallet\Services\WalletLedgerService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TaskVerificationService
{
    public function __construct(
        private readonly WalletLedgerService $walletLedger,
        private readonly SubscriptionEngineService $subscriptionEngine,
        private readonly AdminAuditService $auditService
    ) {}

    public function markUnderReview(TaskSubmission $submission, User $admin): TaskSubmission
    {
        if (! in_array($submission->status, ['pending', 'resubmission_required'], true)) {
            throw new RuntimeException('Submission cannot be moved to Under Review from its current state.');
        }

        return DB::transaction(function () use ($submission, $admin) {
            $prev = $submission->status;
            $submission->update([
                'status' => 'under_review',
                'reviewed_by' => $admin->id,
            ]);

            TaskReview::create([
                'task_submission_id' => $submission->id,
                'admin_id' => $admin->id,
                'action' => 'under_review',
                'previous_status' => $prev,
                'new_status' => 'under_review',
            ]);

            $this->auditService->log(
                'task',
                'mark_submission_under_review',
                "Marked submission {$submission->submission_code} as under_review",
                $submission,
                ['status' => $prev],
                ['status' => 'under_review'],
                $admin->id
            );

            return $submission->fresh();
        });
    }

    public function approve(TaskSubmission $submission, User $admin, ?float $overrideReward = null, ?string $notes = null): TaskSubmission
    {
        return DB::transaction(function () use ($submission, $admin, $overrideReward, $notes) {
            $locked = TaskSubmission::where('id', $submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'approved' || $locked->reward_credited) {
                throw new RuntimeException('This submission has already been approved and credited. Duplicate credit is blocked.');
            }

            if (! in_array($locked->status, ['pending', 'under_review'], true)) {
                throw new RuntimeException('Only pending or under-review submissions can be approved.');
            }

            $prev = $locked->status;
            $reward = $overrideReward !== null ? round($overrideReward, 2) : (float) $locked->requested_reward;

            $locked->update([
                'status' => 'approved',
                'approved_reward' => $reward,
                'reward_credited' => true,
                'reward_credited_at' => now(),
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
                'rejection_reason' => null,
            ]);

            if ($locked->allocation) {
                $locked->allocation->update(['status' => 'completed']);
            }

            if ($reward > 0) {
                $this->walletLedger->creditTaskReward(
                    $locked->user,
                    $locked->id,
                    $locked->submission_code,
                    $reward,
                    $locked->task->title
                );
            }

            TaskReview::create([
                'task_submission_id' => $locked->id,
                'admin_id' => $admin->id,
                'action' => 'approved',
                'previous_status' => $prev,
                'new_status' => 'approved',
                'reason' => $notes,
            ]);

            $trialNotice = $locked->is_free_trial
                ? ' Purchase a subscription package to unlock withdrawals.'
                : '';

            $this->subscriptionEngine->notify(
                $locked->user_id,
                $locked->user_subscription_id,
                'task_approved',
                'Task Approved & Reward Credited!',
                "Your submission {$locked->submission_code} for '{$locked->task->title}' was approved. {$reward} BDT credited to your wallet.{$trialNotice}"
            );

            $this->auditService->log(
                'task',
                'approve_submission',
                "Approved submission {$locked->submission_code} and credited {$reward} BDT to user #{$locked->user_id}",
                $locked,
                ['status' => $prev, 'reward_credited' => false],
                ['status' => 'approved', 'approved_reward' => $reward, 'reward_credited' => true],
                $admin->id
            );

            return $locked->fresh(['user', 'task', 'evidences']);
        });
    }

    public function reject(TaskSubmission $submission, User $admin, string $reason): TaskSubmission
    {
        return DB::transaction(function () use ($submission, $admin, $reason) {
            $locked = TaskSubmission::where('id', $submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'approved' || $locked->reward_credited) {
                throw new RuntimeException('Approved submissions cannot be rejected.');
            }

            $prev = $locked->status;

            $locked->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            TaskReview::create([
                'task_submission_id' => $locked->id,
                'admin_id' => $admin->id,
                'action' => 'rejected',
                'previous_status' => $prev,
                'new_status' => 'rejected',
                'reason' => $reason,
            ]);

            $this->subscriptionEngine->notify(
                $locked->user_id,
                $locked->user_subscription_id,
                'task_rejected',
                'Task Submission Rejected',
                "Your submission {$locked->submission_code} for '{$locked->task->title}' was rejected. Reason: {$reason}"
            );

            $this->auditService->log(
                'task',
                'reject_submission',
                "Rejected submission {$locked->submission_code}: {$reason}",
                $locked,
                ['status' => $prev],
                ['status' => 'rejected', 'rejection_reason' => $reason],
                $admin->id
            );

            return $locked->fresh();
        });
    }

    public function requestResubmission(TaskSubmission $submission, User $admin, string $reason): TaskSubmission
    {
        return DB::transaction(function () use ($submission, $admin, $reason) {
            $locked = TaskSubmission::where('id', $submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'approved' || $locked->reward_credited) {
                throw new RuntimeException('Approved submissions cannot request resubmission.');
            }

            $prev = $locked->status;

            $locked->update([
                'status' => 'resubmission_required',
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            TaskReview::create([
                'task_submission_id' => $locked->id,
                'admin_id' => $admin->id,
                'action' => 'resubmission_required',
                'previous_status' => $prev,
                'new_status' => 'resubmission_required',
                'reason' => $reason,
            ]);

            $this->subscriptionEngine->notify(
                $locked->user_id,
                $locked->user_subscription_id,
                'resubmission_required',
                'Evidence Resubmission Required',
                "Please re-upload evidence for '{$locked->task->title}' ({$locked->submission_code}). Admin note: {$reason}"
            );

            $this->auditService->log(
                'task',
                'request_resubmission',
                "Requested resubmission for {$locked->submission_code}: {$reason}",
                $locked,
                ['status' => $prev],
                ['status' => 'resubmission_required', 'rejection_reason' => $reason],
                $admin->id
            );

            return $locked->fresh();
        });
    }
}
