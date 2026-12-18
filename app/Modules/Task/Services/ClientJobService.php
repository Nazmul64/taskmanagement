<?php

namespace App\Modules\Task\Services;

use App\Models\User;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use App\Modules\Task\Models\Task;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ClientJobService
{
    public function __construct(
        private readonly SubscriptionEngineService $subscriptionEngine
    ) {}

    public static function countryZones(): array
    {
        return [
            'Africa' => [
                'Nigeria', 'South Africa', 'Benin', 'Kenya', 'Ethiopia',
                'Ghana', 'Burundi', 'Tanzania', 'Uganda', 'Angola',
                'Cape Verde', 'Cameroon', 'Central African Republic', 'Chad', 'Ivory Coast',
                'Comoros', 'Senegal', 'Congo', 'Zimbabwe', 'Rwanda',
                'Botswana', 'Djibouti', 'Mozambique', 'Equatorial Guinea', 'Zambia',
                'Eritrea', 'Malawi', 'Mali', 'Burkina Faso', 'Gabon',
                'Gambia', 'Niger', 'Guinea', 'Guinea-Bissau', 'Lesotho',
                'Liberia', 'Madagascar', 'Mauritania', 'Mauritius', 'Namibia',
                'São Tomé and Príncipe', 'Seychelles', 'Sierra Leone', 'Somalia', 'South Sudan',
                'Togo',
            ],
            'Asia' => [
                'China', 'Armenia', 'India', 'Azerbaijan', 'Indonesia',
                'Japan', 'Philippines', 'Bhutan', 'Vietnam', 'Brunei',
                'Thailand', 'Malaysia', 'South Korea', 'Cyprus', 'Singapore',
                'Bangladesh', 'East Timor', 'Georgia', 'Pakistan', 'Sri Lanka',
                'Nepal', 'Myanmar', 'Cambodia', 'Laos', 'Mongolia',
                'Kazakhstan', 'Taiwan', 'Hong Kong', 'North Korea', 'Kyrgyzstan',
                'Maldives', 'Tajikistan', 'Turkmenistan', 'Uzbekistan',
            ],
            'Europe' => [
                'Israel', 'Andorra', 'Iceland', 'Liechtenstein', 'Malta',
                'Monaco', 'Montenegro', 'Russia', 'San Marino', 'Vatican City',
                'Kosovo',
            ],
            'Europe East' => [
                'Poland', 'Romania', 'Czech Republic', 'Hungary', 'Bulgaria',
                'Slovakia', 'Croatia', 'Slovenia', 'Lithuania', 'Latvia',
                'Estonia', 'Serbia', 'Bosnia and Herzegovina', 'North Macedonia', 'Albania',
                'Ukraine', 'Belarus', 'Moldova',
            ],
            'Europe West' => [
                'Germany', 'France', 'Italy', 'Spain', 'Netherlands',
                'Belgium', 'Switzerland', 'Austria', 'Portugal', 'Sweden',
                'Norway', 'Denmark', 'Finland', 'Greece', 'Luxembourg',
            ],
            'Latin America' => [
                'Brazil', 'Mexico', 'Argentina', 'Colombia', 'Chile',
                'Peru', 'Venezuela', 'Ecuador', 'Guatemala', 'Cuba',
                'Bolivia', 'Haiti', 'Dominican Republic', 'Honduras', 'Paraguay',
                'El Salvador', 'Nicaragua', 'Costa Rica', 'Panama', 'Uruguay',
            ],
            'Muslim Countries' => [
                'Saudi Arabia', 'United Arab Emirates', 'Turkey', 'Egypt', 'Iran',
                'Iraq', 'Qatar', 'Kuwait', 'Oman', 'Bahrain',
                'Jordan', 'Lebanon', 'Morocco', 'Algeria', 'Tunisia',
                'Libya', 'Sudan', 'Yemen', 'Syria', 'Afghanistan',
            ],
            'North America' => [
                'Antigua And Barbuda', 'The Bahamas', 'Barbados', 'Belize', 'Dominica',
                'Grenada', 'Jamaica', 'Saint Kitts And Nevis', 'Saint Lucia', 'Saint Vincent',
                'Trinidad And Tobago',
            ],
            'Oceania' => [
                'Fiji Islands', 'Kiribati', 'Marshall Islands', 'Micronesia', 'Nauru',
                'Palau', 'Papua New Guinea', 'Samoa', 'Solomon Islands', 'Tonga',
                'Tuvalu', 'Vanuatu',
            ],
            'South America' => [
                'Guyana', 'Suriname',
            ],
            'Sub-Saharan Africa' => [
                'Eswatini',
            ],
            'Usa Western' => [
                'United States', 'Canada', 'United Kingdom', 'Australia', 'New Zealand',
                'Ireland',
            ],
        ];
    }

    public function postClientJob(User $client, array $data): Task
    {
        $activeJobsCount = Task::where('client_user_id', $client->id)
            ->whereIn('approval_status', ['pending_admin', 'approved'])
            ->whereIn('status', ['draft', 'active'])
            ->count();

        $maxLimit = max(1, (int) ($client->client_max_active_jobs ?: 5));
        if ($activeJobsCount >= $maxLimit) {
            throw new RuntimeException("Job posting limit reached ({$activeJobsCount}/{$maxLimit} active/pending jobs).");
        }

        $workerLimit = max(1, (int) $data['worker_limit']);
        $rewardPerWorker = round((float) $data['reward_amount'], 2);
        $totalBudget = round($workerLimit * $rewardPerWorker, 2);

        if ($totalBudget <= 0) {
            throw new RuntimeException('Total job budget must be greater than zero.');
        }

        return DB::transaction(function () use ($client, $data, $workerLimit, $rewardPerWorker, $totalBudget) {
            $lockedClient = User::where('id', $client->id)->lockForUpdate()->firstOrFail();
            $before = (float) $lockedClient->wallet_balance;

            if ($before < $totalBudget) {
                throw new RuntimeException("Insufficient wallet balance to post this job. Required: ৳{$totalBudget}, Available: ৳{$before}. Please deposit money first.");
            }

            $after = round($before - $totalBudget, 2);

            $task = Task::create([
                'task_category_id' => $data['task_category_id'],
                'subcategory_name' => $data['subcategory_name'] ?? null,
                'platform_type' => $data['platform_type'] ?? 'general',
                'location_type' => $data['location_type'] ?? 'international',
                'target_countries' => ($data['location_type'] ?? 'international') === 'specific' ? ($data['target_countries'] ?? []) : null,
                'title' => $data['title'],
                'description' => $data['description'],
                'instructions' => $data['instructions'],
                'reference_url' => $data['reference_url'] ?? null,
                'reward_amount' => $rewardPerWorker,
                'required_evidence_type' => $data['required_evidence_type'] ?? 'screenshot',
                'proof_requirements' => $data['proof_requirements'] ?? null,
                'required_stay_seconds' => (int) ($data['required_stay_seconds'] ?? 0),
                'requires_ad_click' => (bool) ($data['requires_ad_click'] ?? false),
                'ad_title' => $data['ad_title'] ?? null,
                'ad_url' => $data['ad_url'] ?? null,
                'allow_multiple_evidence' => true,
                'max_evidence_size_kb' => 5120,
                'max_submissions' => $workerLimit,
                'worker_limit' => $workerLimit,
                'total_budget' => $totalBudget,
                'estimated_completion_minutes' => (int) ($data['estimated_completion_minutes'] ?? 3),
                'verification_method' => 'manual',
                'status' => 'draft',
                'approval_status' => 'pending_admin',
                'posted_by_role' => 'client',
                'client_user_id' => $lockedClient->id,
                'created_by' => $lockedClient->id,
                'display_order' => ((int) Task::max('display_order')) + 1,
            ]);

            WalletTransaction::create([
                'user_id' => $lockedClient->id,
                'idempotency_key' => 'client_job_post:'.$task->id,
                'reference_type' => 'client_job',
                'reference_id' => $task->id,
                'type' => 'client_job_post',
                'direction' => 'debit',
                'amount' => $totalBudget,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => 'completed',
                'description' => "Budget locked for Client Job #{$task->id} '{$task->title}' ({$workerLimit} workers × ৳{$rewardPerWorker})",
            ]);

            $lockedClient->wallet_balance = $after;
            $lockedClient->client_locked_balance = round(((float) $lockedClient->client_locked_balance) + $totalBudget, 2);
            $lockedClient->save();

            return $task;
        });
    }

    public function approveClientJob(Task $task, User $admin): Task
    {
        return DB::transaction(function () use ($task) {
            $lockedTask = Task::where('id', $task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->posted_by_role !== 'client' || $lockedTask->approval_status !== 'pending_admin') {
                throw new RuntimeException('Only pending client jobs can be approved.');
            }

            $lockedTask->update([
                'status' => 'active',
                'approval_status' => 'approved',
                'admin_rejection_reason' => null,
            ]);

            if ($lockedTask->client_user_id && (float) $lockedTask->total_budget > 0) {
                $client = User::where('id', $lockedTask->client_user_id)->lockForUpdate()->first();
                if ($client) {
                    $budget = (float) $lockedTask->total_budget;
                    $client->client_locked_balance = round(max(0, ((float) $client->client_locked_balance) - $budget), 2);
                    $client->client_total_spent = round(((float) $client->client_total_spent) + $budget, 2);
                    $client->save();

                    $this->subscriptionEngine->notify(
                        $client->id,
                        null,
                        'client_job_approved',
                        'Your Posted Job is Live!',
                        "Your job '{$lockedTask->title}' has been approved by Admin and is now live for workers."
                    );
                }
            }

            return $lockedTask->fresh();
        });
    }

    public function rejectClientJob(Task $task, User $admin, string $reason): Task
    {
        return DB::transaction(function () use ($task, $reason) {
            $lockedTask = Task::where('id', $task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->posted_by_role !== 'client' || $lockedTask->approval_status !== 'pending_admin') {
                throw new RuntimeException('Only pending client jobs can be rejected.');
            }

            $lockedTask->update([
                'status' => 'paused',
                'approval_status' => 'rejected',
                'admin_rejection_reason' => $reason,
            ]);

            if ($lockedTask->client_user_id && (float) $lockedTask->total_budget > 0) {
                $client = User::where('id', $lockedTask->client_user_id)->lockForUpdate()->first();
                if ($client) {
                    $refund = (float) $lockedTask->total_budget;
                    $before = (float) $client->wallet_balance;
                    $after = round($before + $refund, 2);

                    WalletTransaction::create([
                        'user_id' => $client->id,
                        'idempotency_key' => 'client_job_refund:'.$lockedTask->id,
                        'reference_type' => 'client_job',
                        'reference_id' => $lockedTask->id,
                        'type' => 'client_job_refund',
                        'direction' => 'credit',
                        'amount' => $refund,
                        'balance_before' => $before,
                        'balance_after' => $after,
                        'status' => 'completed',
                        'description' => "Client Job #{$lockedTask->id} rejected & refunded: {$reason}",
                    ]);

                    $client->wallet_balance = $after;
                    $client->client_locked_balance = round(max(0, ((float) $client->client_locked_balance) - $refund), 2);
                    $client->save();

                    $this->subscriptionEngine->notify(
                        $client->id,
                        null,
                        'client_job_rejected',
                        'Client Job Rejected & Refunded',
                        "Your job '{$lockedTask->title}' was rejected and ৳{$refund} was refunded to your wallet. Reason: {$reason}"
                    );
                }
            }

            return $lockedTask->fresh();
        });
    }

    /**
     * All 196 countries with Bangladesh pinned at index 0 as default.
     *
     * @return string[]
     */
    public static function allCountriesDefaultBangladesh(): array
    {
        $all = collect(self::countryZones())
            ->flatten()
            ->map(fn ($c) => trim((string) $c))
            ->filter()
            ->unique()
            ->reject(fn ($c) => strcasecmp($c, 'Bangladesh') === 0)
            ->sort()
            ->values()
            ->all();

        array_unshift($all, 'Bangladesh');

        return $all;
    }
}
