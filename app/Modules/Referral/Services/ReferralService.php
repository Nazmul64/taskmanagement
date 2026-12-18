<?php

namespace App\Modules\Referral\Services;

use App\Models\User;
use App\Modules\Referral\Models\ReferralAuditLog;
use App\Modules\Referral\Models\ReferralCode;
use Illuminate\Support\Facades\DB;

class ReferralService
{
    /**
     * Ensures every user has a permanent unique referral code (e.g. REF10001).
     */
    public function ensureUserReferralCode(User $user): ReferralCode
    {
        if ($user->referral_code) {
            return ReferralCode::firstOrCreate(
                ['user_id' => $user->id],
                ['code' => $user->referral_code, 'is_active' => true]
            );
        }

        return DB::transaction(function () use ($user) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            if ($lockedUser->referral_code) {
                return ReferralCode::firstOrCreate(
                    ['user_id' => $lockedUser->id],
                    ['code' => $lockedUser->referral_code, 'is_active' => true]
                );
            }

            $code = 'REF'.(10000 + $lockedUser->id);
            while (ReferralCode::where('code', $code)->exists() || User::where('referral_code', $code)->exists()) {
                $code = 'REF'.random_int(100000, 999999);
            }

            $lockedUser->update(['referral_code' => $code]);

            return ReferralCode::create([
                'user_id' => $lockedUser->id,
                'code' => $code,
                'is_active' => true,
            ]);
        });
    }

    public function getReferralLinks(User $user): array
    {
        $codeRecord = $this->ensureUserReferralCode($user);
        $code = $codeRecord->code;

        return [
            'code' => $code,
            'web_link' => url('/register?ref='.$code),
            'app_link' => url('/ref/'.$code),
        ];
    }

    public function validateCode(?string $code, ?User $currentUser = null): ?ReferralCode
    {
        $clean = strtoupper(trim((string) $code));
        if ($clean === '') {
            return null;
        }

        $record = ReferralCode::with('user')
            ->where('code', $clean)
            ->where('is_active', true)
            ->first();

        if (! $record || ! $record->user || ! $record->user->is_active || $record->user->referral_suspended) {
            return null;
        }

        if ($currentUser && $record->user_id === $currentUser->id) {
            return null;
        }

        return $record;
    }

    public function audit(?int $actorId, string $action, string $description, array $meta = [], ?string $ip = null): void
    {
        ReferralAuditLog::create([
            'actor_id' => $actorId,
            'action' => $action,
            'description' => $description,
            'meta' => $meta,
            'ip_address' => $ip,
        ]);
    }
}
