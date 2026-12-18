<?php

namespace App\Modules\Audit\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Models\AdminActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $module = $request->query('module', 'all');

        $logs = AdminActivityLog::with('admin')
            ->when($module !== 'all', fn ($q) => $q->where('module', $module))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', compact('logs', 'module'));
    }
}
