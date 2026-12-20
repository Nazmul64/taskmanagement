<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KycSubmission;
use App\Modules\Subscription\Services\SubscriptionEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KycAdminController extends Controller
{
    public function __construct(
        private readonly SubscriptionEngineService $subscriptionEngine
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');

        $submissions = KycSubmission::with(['user', 'reviewer'])
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'rejected' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => KycSubmission::count(),
            'pending' => KycSubmission::where('status', 'pending')->count(),
            'approved' => KycSubmission::where('status', 'approved')->count(),
            'rejected' => KycSubmission::where('status', 'rejected')->count(),
        ];

        return view('admin.kyc.index', compact('submissions', 'status', 'counts'));
    }

    public function show(KycSubmission $kyc): View
    {
        $kyc->load(['user', 'reviewer']);

        return view('admin.kyc.show', compact('kyc'));
    }

    public function approve(Request $request, KycSubmission $kyc): RedirectResponse
    {
        DB::transaction(function () use ($request, $kyc) {
            $locked = KycSubmission::where('id', $kyc->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'approved',
                'rejection_reason' => null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $locked->user->update([
                'kyc_status' => 'approved',
                'kyc_verified' => true,
                'kyc_verified_at' => now(),
            ]);

            $this->subscriptionEngine->notify(
                $locked->user_id,
                null,
                'kyc_approved',
                'KYC Approved — Blue Tick Activated!',
                'Congratulations! Your identity verification ('.$locked->document_type_label.') has been approved. Your account now displays the Verified Blue Tick badge.'
            );
        });

        return back()->with('success', "KYC approved for '{$kyc->user->name}'! Blue Tick badge is now live.");
    }

    public function reject(Request $request, KycSubmission $kyc): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $kyc, $validated) {
            $locked = KycSubmission::where('id', $kyc->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $locked->user->update([
                'kyc_status' => 'rejected',
                'kyc_verified' => false,
            ]);

            $this->subscriptionEngine->notify(
                $locked->user_id,
                null,
                'kyc_rejected',
                'KYC Verification Rejected',
                "Your KYC submission was rejected. Reason: {$validated['rejection_reason']}. Please upload clear documents and resubmit."
            );
        });

        return back()->with('success', "KYC rejected for '{$kyc->user->name}'. User has been notified to resubmit.");
    }
}
