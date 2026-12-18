<?php

namespace App\Modules\Task\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TaskCategory;
use App\Modules\Task\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskCategoryController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function index(): View
    {
        $categories = TaskCategory::withCount('tasks')->orderBy('display_order')->orderBy('name')->get();

        return view('admin.tasks.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'subcategories_text' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:80'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['display_order'] = $validated['display_order'] ?? 0;
        $validated['subcategories'] = $this->parseSubcategories($request->input('subcategories_text', ''));
        unset($validated['subcategories_text']);

        $this->taskService->createCategory($validated);

        return back()->with('success', 'Task category & subcategories created.');
    }

    public function update(Request $request, TaskCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'subcategories_text' => ['nullable', 'string'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['subcategories'] = $this->parseSubcategories($request->input('subcategories_text', ''));
        unset($validated['subcategories_text']);

        $this->taskService->updateCategory($category, $validated);

        return back()->with('success', "Category '{$category->name}' & subcategories updated.");
    }

    public function destroy(TaskCategory $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'Task category archived.');
    }

    public function subcategories(Request $request): View
    {
        $allCategories = TaskCategory::orderBy('display_order')->orderBy('name')->get();
        $selectedCategoryId = $request->integer('category_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $filteredCategories = $allCategories
            ->when($selectedCategoryId, fn ($c) => $c->where('id', $selectedCategoryId));

        $rows = [];
        foreach ($filteredCategories as $cat) {
            foreach (($cat->subcategories ?? []) as $sub) {
                if ($search !== '' && ! str_contains(strtolower($sub), strtolower($search)) && ! str_contains(strtolower($cat->name), strtolower($search))) {
                    continue;
                }
                $rows[] = [
                    'category' => $cat,
                    'name' => $sub,
                ];
            }
        }

        return view('admin.tasks.subcategories.index', [
            'allCategories' => $allCategories,
            'selectedCategoryId' => $selectedCategoryId,
            'search' => $search,
            'rows' => $rows,
        ]);
    }

    public function storeSubcategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'task_category_id' => ['required', 'exists:task_categories,id'],
            'subcategory_names' => ['required', 'string'],
        ]);

        $category = TaskCategory::findOrFail($validated['task_category_id']);
        $incoming = $this->parseSubcategories($validated['subcategory_names']);

        if (empty($incoming)) {
            return back()->with('error', 'Please enter at least one subcategory name.');
        }

        $existing = $category->subcategories ?? [];
        $merged = collect(array_merge($existing, $incoming))
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $addedCount = max(0, count($merged) - count($existing));
        $category->update(['subcategories' => $merged]);

        return back()->with('success', $addedCount > 0
            ? "{$addedCount} subcategory(ies) added under '{$category->name}'."
            : "Subcategory already exists under '{$category->name}'.");
    }

    public function updateSubcategory(Request $request, TaskCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'old_name' => ['required', 'string', 'max:160'],
            'new_name' => ['required', 'string', 'max:160'],
        ]);

        $oldName = trim($validated['old_name']);
        $newName = trim($validated['new_name']);

        $subs = collect($category->subcategories ?? [])
            ->map(fn ($s) => trim((string) $s) === $oldName ? $newName : trim((string) $s))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $category->update(['subcategories' => $subs]);

        // Keep existing tasks in sync if they used the old subcategory name
        Task::where('task_category_id', $category->id)
            ->where('subcategory_name', $oldName)
            ->update(['subcategory_name' => $newName]);

        return back()->with('success', "Subcategory renamed to '{$newName}' under '{$category->name}'.");
    }

    public function destroySubcategory(Request $request, TaskCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
        ]);

        $target = trim($validated['name']);
        $subs = collect($category->subcategories ?? [])
            ->filter(fn ($s) => trim((string) $s) !== $target)
            ->values()
            ->all();

        $category->update(['subcategories' => $subs]);

        return back()->with('success', "Subcategory '{$target}' removed from '{$category->name}'.");
    }

    private function parseSubcategories(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
