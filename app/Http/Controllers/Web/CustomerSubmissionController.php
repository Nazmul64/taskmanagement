<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Task\Models\TaskSubmission;
use App\Modules\Task\Services\TaskSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CustomerSubmissionController extends Controller
{
    public function __construct(
        private readonly TaskSubmissionService $submissionService
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();

        $submissions = TaskSubmission::with(['task.category', 'evidences'])
            ->where('user_id', $request->user()->id)
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => TaskSubmission::where('user_id', $request->user()->id)->count(),
            'pending' => TaskSubmission::where('user_id', $request->user()->id)->whereIn('status', ['pending', 'under_review'])->count(),
            'approved' => TaskSubmission::where('user_id', $request->user()->id)->where('status', 'approved')->count(),
            'resubmission_required' => TaskSubmission::where('user_id', $request->user()->id)->where('status', 'resubmission_required')->count(),
            'rejected' => TaskSubmission::where('user_id', $request->user()->id)->where('status', 'rejected')->count(),
        ];

        return view('customer.submissions.index', compact('submissions', 'statusFilter', 'counts'));
    }

    public function resubmit(Request $request, TaskSubmission $submission): RedirectResponse
    {
        $request->validate([
            'user_notes' => ['nullable', 'string', 'max:1000'],
            'evidences' => ['nullable', 'array'],
            'evidences.*' => ['file'],
            'evidence' => ['nullable', 'file'],
        ]);

        $files = [];
        if ($request->hasFile('evidences')) {
            $files = $request->file('evidences');
        } elseif ($request->hasFile('evidence')) {
            $files = [$request->file('evidence')];
        }

        try {
            $this->submissionService->resubmit(
                $request->user(),
                $submission,
                $files,
                $request->input('user_notes')
            );

            return redirect()
                ->route('customer.submissions.index')
                ->with('success', 'Updated evidence resubmitted for Admin review!');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
