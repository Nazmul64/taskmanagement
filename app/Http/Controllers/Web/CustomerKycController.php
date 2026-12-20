<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\KycSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerKycController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $submissions = KycSubmission::where('user_id', $user->id)->latest()->get();
        $latest = $submissions->first();

        return view('customer.kyc.index', compact('user', 'submissions', 'latest'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->kyc_verified) {
            return back()->with('error', 'Your account is already KYC verified with a Blue Tick badge.');
        }

        if (KycSubmission::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            return back()->with('error', 'You already have a KYC submission pending Admin review.');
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

        KycSubmission::create([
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

        return back()->with('success', 'KYC submitted successfully! Once Admin approves, your account will receive a Blue Tick verified badge.');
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
