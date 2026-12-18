<?php

namespace App\Modules\Referral\Services;

use App\Models\User;
use App\Modules\Referral\Models\ReferralAttribution;
use App\Modules\Referral\Models\ReferralClickLog;
use App\Modules\Referral\Models\ReferralRelationship;
use App\Modules\Referral\Models\ReferralSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralTrackingService
{
    public function __construct(
        private readonly ReferralService $referralService
    ) {}

    public function recordVisit(string $code, ?string $ip = null, ?string $userAgent = null, string $source = 'web'): ?ReferralAttribution
    {
        $codeRecord = $this->referralService->validateCode($code);
        if (! $codeRecord) {
            return null;
        }

        $codeRecord->increment('total_clicks');

        ReferralClickLog::create([
            'referral_code_id' => $codeRecord->id,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 490) : null,
            'source' => $source,
        ]);

        $settings = ReferralSetting::current();
        $days = max(1, (int) $settings->attribution_validity_days);

        return ReferralAttribution::create([
            'visitor_token' => Str::random(48),
            'referral_code' => $codeRecord->code,
            'referrer_user_id' => $codeRecord->user_id,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 490) : null,
            'expires_at' => now()->addDays($days),
        ]);
    }

    /**
     * Permanently binds a newly registered user to ONE direct referrer.
     * Prevents self-referral, duplicate parent, and cycles.
     * NEVER generates commission on registration alone!
     */
    public function attachReferrerOnRegistration(User $newUser, ?string $code, ?string $visitorToken = null, ?string $ip = null): ?ReferralRelationship
    {
        // Ensure the new user gets their own unique referral code immediately
        $this->referralService->ensureUserReferralCode($newUser);

        if (! $code && $visitorToken) {
            $attr = ReferralAttribution::where('visitor_token', $visitorToken)
                ->where('expires_at', '>', now())
                ->whereNull('converted_at')
                ->latest()
                ->first();
            if ($attr) {
                $code = $attr->referral_code;
            }
        }

        $codeRecord = $this->referralService->validateCode($code, $newUser);
        if (! $codeRecord) {
            return null;
        }

        // Prevent self-referral and duplicate direct referrer
        if ($codeRecord->user_id === $newUser->id) {
            return null;
        }

        if ($newUser->referred_by_user_id !== null || ReferralRelationship::where('child_user_id', $newUser->id)->exists()) {
            return null;
        }

        return DB::transaction(function () use ($newUser, $codeRecord, $visitorToken, $ip) {
            $relationship = ReferralRelationship::create([
                'parent_user_id' => $codeRecord->user_id,
                'child_user_id' => $newUser->id,
                'referral_code_used' => $codeRecord->code,
                'attributed_at' => now(),
            ]);

            $newUser->update(['referred_by_user_id' => $codeRecord->user_id]);
            $codeRecord->increment('total_registrations');

            if ($visitorToken) {
                ReferralAttribution::where('visitor_token', $visitorToken)
                    ->whereNull('converted_at')
                    ->update([
                        'converted_at' => now(),
                        'converted_user_id' => $newUser->id,
                    ]);
            }

            $this->referralService->audit(
                $newUser->id,
                'referral_registered',
                "User #{$newUser->id} registered under referrer #{$codeRecord->user_id} using code {$codeRecord->code}",
                [
                    'parent_user_id' => $codeRecord->user_id,
                    'child_user_id' => $newUser->id,
                    'code' => $codeRecord->code,
                ],
                $ip
            );

            return $relationship;
        });
    }
}
