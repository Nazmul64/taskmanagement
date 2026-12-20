<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KycSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KycApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $submissions = KycSubmission::where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn (KycSubmission $k) => [
                'id' => $k->id,
                'applicant_category' => $k->applicant_category,
                'document_type' => $k->document_type,
                'document_type_label' => $k->document_type_label,
                'full_name' => $k->full_name,
                'document_number' => $k->document_number,
                'front_image_url' => $k->front_image_url,
                'back_image_url' => $k->back_image_url,
                'status' => $k->status,
                'rejection_reason' => $k->rejection_reason,
                'created_at' => $k->created_at?->toIso8601String(),
                'reviewed_at' => $k->reviewed_at?->toIso8601String(),
            ]);

        return response()->json([
            'kyc_status' => $user->kyc_status ?? 'unverified',
            'kyc_verified' => (bool) $user->kyc_verified,
            'kyc_verified_at' => $user->kyc_verified_at?->toIso8601String(),
            'latest_submission' => $submissions->first(),
            'submissions' => $submissions,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->kyc_verified) {
            return response()->json(['message' => 'Your account is already KYC verified (Blue Tick active).'], 422);
        }

        if (KycSubmission::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            return response()->json(['message' => 'You already have a KYC submission pending Admin review.'], 422);
        }

        $validated = $request->validate([
            'applicant_category' => ['required', 'in:local,international,student'],
            'document_type' => ['required', 'in:nid,driving_license,passport,birth_certificate'],
            'full_name' => ['required', 'string', 'max:160'],
            'document_number' => ['required', 'string', 'max:120'],
            'front_image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'back_image' => [
                $request->input('document_type') === 'nid' ? 'required' : 'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ]);

        $frontPath = $this->storeKycFile($request, 'front_image', $user->id);
        $backPath = $request->hasFile('back_image')
            ? $this->storeKycFile($request, 'back_image', $user->id)
            : null;

        $kyc = KycSubmission::create([
            'user_id' => $user->id,
            'applicant_category' => $validated['applicant_category'],
            'document_type' => $validated['document_type'],
            'full_name' => $validated['full_name'],
            'document_number' => $validated['document_number'],
            'front_image' => $frontPath,
            'back_image' => $backPath,
            'status' => 'pending',
        ]);

        $user->update(['kyc_status' => 'pending']);

        return response()->json([
            'message' => 'KYC submitted successfully! Pending Admin approval for your Blue Tick badge.',
            'kyc_status' => 'pending',
            'submission' => [
                'id' => $kyc->id,
                'document_type' => $kyc->document_type,
                'document_type_label' => $kyc->document_type_label,
                'status' => $kyc->status,
                'front_image_url' => $kyc->front_image_url,
                'back_image_url' => $kyc->back_image_url,
            ],
        ], 201);
    }

    private function storeKycFile(Request $request, string $field, int $userId): string
    {
        $file = $request->file($field);
        $dir = public_path('uploads/kyc');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = "kyc_{$userId}_{$field}_".now()->format('YmdHis').'_'.Str::random(5).'.'.$file->getClientOriginalExtension();
        $file->move($dir, $filename);

        return 'uploads/kyc/'.$filename;
    }
}
