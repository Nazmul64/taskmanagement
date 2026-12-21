<?php

namespace App\Modules\Task\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Services\ClientJobService;
use App\Modules\Task\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly ClientJobService $clientJobService
    ) {}

    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');

        $tasks = Task::with(['category', 'client'])
            ->withCount('submissions')
            ->when($filter === 'client', fn ($q) => $q->whereNotNull('client_user_id'))
            ->orderByRaw("CASE WHEN approval_status = 'pending_admin' THEN 0 ELSE 1 END")
            ->orderBy('display_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.tasks.index', compact('tasks', 'filter'));
    }

    public function create(): View
    {
        $categories = TaskCategory::where('is_active', true)->orderBy('display_order')->get();
        $plans = SubscriptionPlan::where('status', 'active')->orderBy('display_order')->get();

        return view('admin.tasks.form', ['task' => null, 'categories' => $categories, 'plans' => $plans]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTask($request);
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $dir = public_path('uploads/tasks');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'task_'.now()->format('YmdHis').'_'.\Illuminate\Support\Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $filename);
            $validated['image'] = 'uploads/tasks/'.$filename;
        }
        $validated['allow_multiple_evidence'] = $request->boolean('allow_multiple_evidence');
        $validated['requires_ad_click'] = $request->boolean('requires_ad_click');
        $validated['display_order'] = (int) ($validated['display_order'] ?? ((int) Task::max('display_order') + 1));

        $this->taskService->createTask($validated, $request->user()->id);

        return redirect()->route('admin.tasks.index')->with('success', 'Task created successfully.');
    }

    public function edit(Task $task): View
    {
        $categories = TaskCategory::orderBy('display_order')->get();
        $plans = SubscriptionPlan::orderBy('display_order')->get();

        return view('admin.tasks.form', compact('task', 'categories', 'plans'));
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $validated = $this->validateTask($request);
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $dir = public_path('uploads/tasks');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'task_'.now()->format('YmdHis').'_'.\Illuminate\Support\Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $filename);
            $validated['image'] = 'uploads/tasks/'.$filename;
        }
        $validated['allow_multiple_evidence'] = $request->boolean('allow_multiple_evidence');
        $validated['requires_ad_click'] = $request->boolean('requires_ad_click');

        $this->taskService->updateTask($task, $validated);

        return redirect()->route('admin.tasks.index')->with('success', 'Task updated successfully.');
    }

    public function reorder(Request $request, Task $task): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', 'in:up,down,top,bottom'],
        ])['direction'];

        $ordered = Task::orderBy('display_order')->orderBy('id')->get()->values();
        $index = $ordered->search(fn (Task $t) => $t->id === $task->id);

        if ($index !== false) {
            $items = $ordered->all();
            $current = $items[$index];

            if ($direction === 'up' && $index > 0) {
                [$items[$index - 1], $items[$index]] = [$items[$index], $items[$index - 1]];
            } elseif ($direction === 'down' && $index < count($items) - 1) {
                [$items[$index + 1], $items[$index]] = [$items[$index], $items[$index + 1]];
            } elseif ($direction === 'top') {
                array_splice($items, $index, 1);
                array_unshift($items, $current);
            } elseif ($direction === 'bottom') {
                array_splice($items, $index, 1);
                $items[] = $current;
            }

            foreach ($items as $pos => $item) {
                $item->update(['display_order' => $pos + 1]);
            }
        }

        return back()->with('success', "Task '{$task->title}' order updated.");
    }

    public function approveClientJob(Request $request, Task $task): RedirectResponse
    {
        try {
            $this->clientJobService->approveClientJob($task, $request->user());

            return back()->with('success', "Client Job '{$task->title}' approved and published live!");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectClientJob(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $this->clientJobService->rejectClientJob($task, $request->user(), $validated['reason']);

            return back()->with('success', "Client Job '{$task->title}' rejected and budget refunded to Client's wallet.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->taskService->deleteTask($task);

        return redirect()->route('admin.tasks.index')->with('success', 'Task archived successfully.');
    }

    private function validateTask(Request $request): array
    {
        return $request->validate([
            'task_category_id' => ['required', 'exists:task_categories,id'],
            'subcategory_name' => ['nullable', 'string', 'max:160'],
            'subscription_plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'platform_type' => ['required', 'in:general,facebook_follow,facebook_like,facebook_comment,facebook_share,youtube_subscribe,youtube_watch,website_visit_ad'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'instructions' => ['required', 'string'],
            'reference_url' => ['nullable', 'url', 'max:2048'],
            'image' => ['nullable', 'image', 'max:4096'],
            'reward_amount' => ['required', 'numeric', 'min:0'],
            'required_evidence_type' => ['required', 'in:screenshot,pdf,screenshot_or_pdf,timer_visit,none'],
            'required_stay_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'ad_title' => ['nullable', 'string', 'max:200'],
            'ad_url' => ['nullable', 'url', 'max:2048'],
            'max_evidence_size_kb' => ['required', 'integer', 'min:100', 'max:20480'],
            'max_submissions' => ['nullable', 'integer', 'min:1'],
            'daily_availability' => ['nullable', 'integer', 'min:1'],
            'start_date' => ['nullable', 'date'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'estimated_completion_minutes' => ['required', 'integer', 'min:1'],
            'verification_method' => ['required', 'in:manual,auto_timer'],
            'status' => ['required', 'in:draft,active,paused,expired'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
