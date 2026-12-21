<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeAdminController extends Controller
{
    public function index(): View
    {
        $notices = Notice::orderBy('display_order')
            ->latest('id')
            ->get();

        return view('admin.notices.index', compact('notices'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:3000'],
            'type' => ['required', 'in:info,success,warning,urgent'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        Notice::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'display_order' => (int) ($validated['display_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Notice::clearCache();

        return back()->with('success', 'Notice published! It is now live on Website & Mobile App.');
    }

    public function update(Request $request, Notice $notice): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:3000'],
            'type' => ['required', 'in:info,success,warning,urgent'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $notice->update([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'display_order' => (int) ($validated['display_order'] ?? 0),
            'is_active' => $request->boolean('is_active', $notice->is_active),
        ]);

        Notice::clearCache();

        return back()->with('success', 'Notice updated successfully.');
    }

    public function toggle(Notice $notice): RedirectResponse
    {
        $notice->update(['is_active' => ! $notice->is_active]);
        Notice::clearCache();

        return back()->with('success', $notice->is_active ? 'Notice enabled.' : 'Notice hidden.');
    }

    public function destroy(Notice $notice): RedirectResponse
    {
        $notice->delete();
        Notice::clearCache();

        return back()->with('success', 'Notice deleted.');
    }
}
