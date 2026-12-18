<?php

namespace App\Modules\Wallet\Services;

use App\Models\User;
use App\Modules\Audit\Services\AdminAuditService;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class WalletLedgerService
{
    public function __construct(
        private readonly AdminAuditService $auditService
    ) {}

    public function creditTaskReward(
        User $user,
        int $submissionId,
        string $submissionCode,
        float $amount,
        string $taskTitle
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new RuntimeException('Reward amount must be greater than zero.');
        }

        $idempotencyKey = 'task_reward:'.$submissionId;

        return DB::transaction(function () use ($user, $submissionId, $submissionCode, $amount, $taskTitle, $idempotencyKey) {
            $existing = WalletTransaction::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $before = (float) $lockedUser->wallet_balance;
            $after = round($before + $amount, 2);

            $tx = WalletTransaction::create([
                'user_id' => $lockedUser->id,
                'idempotency_key' => $idempotencyKey,
                'reference_type' => 'task_submission',
                'reference_id' => $submissionId,
                'type' => 'task_reward',
                'direction' => 'credit',
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => 'completed',
                'description' => "Task reward approved ({$submissionCode}): {$taskTitle}",
                'meta' => [
                    'submission_id' => $submissionId,
                    'submission_code' => $submissionCode,
                ],
            ]);

            $lockedUser->wallet_balance = $after;
            $lockedUser->save();

            return $tx;
        });
    }

    public function adjustBalance(
        User $user,
        string $direction,
        float $amount,
        string $description,
        ?int $adminId = null
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new RuntimeException('Adjustment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($user, $direction, $amount, $description, $adminId) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $before = (float) $lockedUser->wallet_balance;

            if ($direction === 'debit' && $before < $amount) {
                throw new RuntimeException('Insufficient wallet balance.');
            }

            $after = $direction === 'credit'
                ? round($before + $amount, 2)
                : round($before - $amount, 2);

            $tx = WalletTransaction::create([
                'user_id' => $lockedUser->id,
                'idempotency_key' => 'adjustment:'.Str::uuid(),
                'reference_type' => 'admin_adjustment',
                'reference_id' => $adminId,
                'type' => 'adjustment',
                'direction' => $direction,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => 'completed',
                'description' => $description,
            ]);

            $lockedUser->wallet_balance = $after;
            $lockedUser->save();

            $this->auditService->log(
                'wallet',
                'wallet_adjustment',
                "Admin {$direction}ed {$amount} BDT for user #{$lockedUser->id}: {$description}",
                $tx,
                ['wallet_balance' => $before],
                ['wallet_balance' => $after],
                $adminId
            );

            return $tx;
        });
    }
}
