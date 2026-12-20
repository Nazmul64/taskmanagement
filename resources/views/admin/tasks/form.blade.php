@extends('admin.layouts.app')

@section('title', $task ? 'Edit Task' : 'Create Task')
@section('header', $task ? "Edit Task: {$task->title}" : 'Create New Task')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-6 w-full shadow-sm">
    <form method="POST" enctype="multipart/form-data" action="{{ $task ? route('admin.tasks.update', $task) : route('admin.tasks.store') }}" class="space-y-5">
        @csrf
        @if ($task) @method('PUT') @endif

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Task Title *</label>
                <input type="text" name="title" value="{{ old('title', $task?->title) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Micro-Job Action Type *</label>
                <select name="platform_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ([
                        'general' => 'General Micro-Job',
                        'facebook_follow' => 'Facebook Page Follow',
                        'facebook_like' => 'Facebook Post Like',
                        'facebook_comment' => 'Facebook Post Comment',
                        'facebook_share' => 'Facebook Post Share',
                        'youtube_subscribe' => 'YouTube Channel Subscribe',
                        'youtube_watch' => 'YouTube Video Watch (Timer)',
                        'website_visit_ad' => 'Website Visit + Timer + Ad Click',
                    ] as $val => $lbl)
                        <option value="{{ $val }}" @selected(old('platform_type', $task?->platform_type ?? 'general') === $val)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Task Category *</label>
                <select id="adminTaskCategorySelect" name="task_category_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('task_category_id', $task?->task_category_id) == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Subcategory</label>
                <select id="adminTaskSubcategorySelect" name="subcategory_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Select Subcategory --</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Exclusive Subscription Package</label>
                <select name="subscription_plan_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Packages / Free Trial</option>
                    @foreach ($plans as $pl)
                        <option value="{{ $pl->id }}" @selected(old('subscription_plan_id', $task?->subscription_plan_id) == $pl->id)>{{ $pl->name }} Only</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Reward Amount (BDT) *</label>
                <input type="number" step="0.01" min="0" name="reward_amount" value="{{ old('reward_amount', $task?->reward_amount ?? 10) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Required Evidence Type *</label>
                <select name="required_evidence_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['screenshot' => 'Screenshot (JPG/PNG)', 'pdf' => 'PDF Document', 'screenshot_or_pdf' => 'Screenshot or PDF', 'timer_visit' => 'Website Visit Timer (No File)', 'none' => 'None'] as $v => $lbl)
                        <option value="{{ $v }}" @selected(old('required_evidence_type', $task?->required_evidence_type ?? 'screenshot') === $v)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Verification Method *</label>
                <select name="verification_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="manual" @selected(old('verification_method', $task?->verification_method ?? 'manual') === 'manual')>Manual Admin Review</option>
                    <option value="auto_timer" @selected(old('verification_method', $task?->verification_method) === 'auto_timer')>Auto Timer Verification</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Reference URL (Website / YouTube / Facebook)</label>
                <input type="url" name="reference_url" value="{{ old('reference_url', $task?->reference_url) }}" placeholder="https://..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Required Stay / Watch Seconds</label>
                <input type="number" min="0" max="3600" name="required_stay_seconds" value="{{ old('required_stay_seconds', $task?->required_stay_seconds ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Display Order (Lower = Top)</label>
                <input type="number" min="0" name="display_order" value="{{ old('display_order', $task?->display_order ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <!-- Post-Timer Ad Click Configuration -->
        <div class="border border-amber-200 bg-amber-50/60 rounded-xl p-4 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <label class="inline-flex items-center gap-2 text-sm font-medium text-amber-950 py-2">
                <input type="checkbox" name="requires_ad_click" value="1" @checked(old('requires_ad_click', $task?->requires_ad_click)) class="rounded border-amber-300">
                Show Ad After Timer & Require Ad Click
            </label>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Ad Button / Popup Title</label>
                <input type="text" name="ad_title" value="{{ old('ad_title', $task?->ad_title) }}" placeholder="Click Sponsored Ad to Continue" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Ad Destination URL</label>
                <input type="url" name="ad_url" value="{{ old('ad_url', $task?->ad_url) }}" placeholder="https://..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Max File Size (KB) *</label>
                <input type="number" min="100" max="20480" name="max_evidence_size_kb" value="{{ old('max_evidence_size_kb', $task?->max_evidence_size_kb ?? 5120) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Est. Time (Minutes) *</label>
                <input type="number" min="1" name="estimated_completion_minutes" value="{{ old('estimated_completion_minutes', $task?->estimated_completion_minutes ?? 3) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Max Submissions</label>
                <input type="number" min="1" name="max_submissions" value="{{ old('max_submissions', $task?->max_submissions) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Daily Availability</label>
                <input type="number" min="1" name="daily_availability" value="{{ old('daily_availability', $task?->daily_availability) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Start Date</label>
                <input type="datetime-local" name="start_date" value="{{ old('start_date', $task?->start_date?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Expiration Date</label>
                <input type="datetime-local" name="expiration_date" value="{{ old('expiration_date', $task?->expiration_date?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Task Status *</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['active', 'draft', 'paused', 'expired'] as $s)
                        <option value="{{ $s }}" @selected(old('status', $task?->status ?? 'active') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Description *</label>
            <textarea name="description" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description', $task?->description) }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Step-by-Step Instructions *</label>
            <textarea name="instructions" rows="4" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('instructions', $task?->instructions) }}</textarea>
        </div>

        <div class="flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="allow_multiple_evidence" value="1" @checked(old('allow_multiple_evidence', $task?->allow_multiple_evidence)) class="rounded border-slate-300">
                Allow Multiple Evidence Uploads
            </label>
            <div>
                <label class="text-xs font-medium text-slate-600 mr-2">Task Banner Image:</label>
                <input type="file" name="image" accept="image/*" class="text-xs">
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
                {{ $task ? 'Update Task' : 'Create Task' }}
            </button>
            <a href="{{ route('admin.tasks.index') }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>
</div>

@php
    $categorySubMap = $categories->mapWithKeys(fn ($c) => [$c->id => ($c->subcategories ?? [])]);
    $initialSubcategory = old('subcategory_name', $task?->subcategory_name ?? '');
@endphp
<script>
    (function () {
        const subMap = @json($categorySubMap);
        const initialSub = @json($initialSubcategory);
        const catSelect = document.getElementById('adminTaskCategorySelect');
        const subSelect = document.getElementById('adminTaskSubcategorySelect');

        function populateSubcategories(keepInitial) {
            const subs = subMap[catSelect.value] || [];
            const currentVal = keepInitial ? initialSub : subSelect.value;
            subSelect.innerHTML = '<option value="">-- Select Subcategory --</option>';
            subs.forEach(function (name) {
                const opt = document.createElement('option');
                opt.value = name;
                opt.textContent = name;
                if (name === currentVal) {
                    opt.selected = true;
                }
                subSelect.appendChild(opt);
            });
            if (currentVal && !subs.includes(currentVal)) {
                const opt = document.createElement('option');
                opt.value = currentVal;
                opt.textContent = currentVal;
                opt.selected = true;
                subSelect.appendChild(opt);
            }
        }

        catSelect.addEventListener('change', function () { populateSubcategories(false); });
        populateSubcategories(true);
    })();
</script>
@endsection
