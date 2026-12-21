<?php

namespace App\Modules\Subscription\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SubscriptionPlanController extends Controller
{
    public function __construct(
        private readonly SubscriptionPlanService $planService
    ) {}

    public function index(): View
    {
        $plans = SubscriptionPlan::with(['features'])
            ->withCount('userSubscriptions')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        return view('admin.subscriptions.plans.index', compact('plans'));
    }

    public function create(): View
    {
        return view('admin.subscriptions.plans.form', ['plan' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->normalizePlanData($request, $this->validatePlan($request));

        if ($request->hasFile('image')) {
            $validated['image'] = $this->storePlanImage($request);
        }

        $features = $this->parseFeatures((string) ($request->input('features_text') ?? ''));
        $this->planService->create($validated, $features);

        return redirect()->route('admin.plans.index')->with('success', 'Subscription package created successfully.');
    }

    public function edit(SubscriptionPlan $plan): View
    {
        $plan->load('features');

        return view('admin.subscriptions.plans.form', compact('plan'));
    }

    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $this->normalizePlanData($request, $this->validatePlan($request), $plan);

        if ($request->hasFile('image')) {
            $validated['image'] = $this->storePlanImage($request);
        }

        $features = $this->parseFeatures((string) ($request->input('features_text') ?? ''));
        $this->planService->update($plan, $validated, $features);

        return redirect()->route('admin.plans.index')->with('success', 'Subscription package updated successfully.');
    }

    private function normalizePlanData(Request $request, array $validated, ?SubscriptionPlan $existing = null): array
    {
        $validated['price_bdt'] = (float) ($validated['price_bdt'] ?? 0);
        $validated['profit_percentage'] = (float) ($validated['profit_percentage'] ?? 0);
        $validated['duration_value'] = (int) ($validated['duration_value'] ?? 30);
        $validated['duration_unit'] = $validated['duration_unit'] ?: 'days';
        $validated['daily_task_limit'] = (int) ($validated['daily_task_limit'] ?? 1);
        $validated['task_reset_hours'] = (int) ($validated['task_reset_hours'] ?? 12);
        $validated['min_withdrawal_eligibility'] = (float) ($validated['min_withdrawal_eligibility'] ?? 0);
        $validated['has_website_visit'] = $request->boolean('has_website_visit');
        $validated['website_visit_timer_seconds'] = (int) ($validated['website_visit_timer_seconds'] ?? 0);
        $validated['status'] = $validated['status'] ?: 'active';
        $validated['display_order'] = array_key_exists('display_order', $validated) && $validated['display_order'] !== null
            ? (int) $validated['display_order']
            : ($existing ? (int) $existing->display_order : ((int) SubscriptionPlan::max('display_order') + 1));

        return $validated;
    }

    public function toggleStatus(SubscriptionPlan $plan): RedirectResponse
    {
        $this->planService->toggleStatus($plan);

        return back()->with('success', "Package '{$plan->name}' status updated.");
    }

    public function reorder(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', 'in:up,down,top,bottom'],
        ])['direction'];

        $ordered = SubscriptionPlan::orderBy('display_order')->orderBy('id')->get()->values();
        $index = $ordered->search(fn (SubscriptionPlan $p) => $p->id === $plan->id);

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

        return back()->with('success', "Package '{$plan->name}' order updated.");
    }

    public function destroy(SubscriptionPlan $plan): RedirectResponse
    {
        $mode = $this->planService->delete($plan);
        $msg = $mode === 'soft_deleted'
            ? "Package '{$plan->name}' has existing transactions and was safely soft-deleted."
            : "Package '{$plan->name}' was permanently deleted.";

        return redirect()->route('admin.plans.index')->with('success', $msg);
    }

    private function storePlanImage(Request $request): string
    {
        $file = $request->file('image');
        $uploadDir = public_path('uploads/subscription');
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = now()->format('YmdHis').'_'.Str::random(8).'.'.$file->getClientOriginalExtension();
        $file->move($uploadDir, $filename);

        return 'uploads/subscription/'.$filename;
    }

    private function validatePlan(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:4096'],
            'price_bdt' => ['nullable', 'numeric', 'min:0'],
            'profit_percentage' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'duration_value' => ['nullable', 'integer', 'min:1'],
            'duration_unit' => ['nullable', 'in:days,months,years'],
            'daily_task_limit' => ['nullable', 'integer', 'min:1'],
            'per_task_reward' => ['nullable', 'numeric', 'min:0'],
            'task_reset_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'total_task_limit' => ['nullable', 'integer', 'min:1'],
            'max_daily_reward' => ['nullable', 'numeric', 'min:0'],
            'min_withdrawal_eligibility' => ['nullable', 'numeric', 'min:0'],
            'facebook_url' => ['nullable', 'url', 'max:2048'],
            'youtube_url' => ['nullable', 'url', 'max:2048'],
            'website_url' => ['nullable', 'url', 'max:2048'],
            'website_visit_timer_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'ad_title' => ['nullable', 'string', 'max:200'],
            'ad_url' => ['nullable', 'url', 'max:2048'],
            'status' => ['nullable', 'in:active,inactive'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function parseFeatures(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
