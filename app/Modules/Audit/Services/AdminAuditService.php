<?php

namespace App\Modules\Audit\Services;

use App\Modules\Audit\Models\AdminActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AdminAuditService
{
    public function log(
        string $module,
        string $action,
        string $description,
        ?Model $target = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $adminId = null
    ): AdminActivityLog {
        return AdminActivityLog::create([
            'admin_id' => $adminId ?? Auth::id(),
            'module' => $module,
            'action' => $action,
            'target_type' => $target ? $target->getMorphClass() : null,
            'target_id' => $target?->getKey(),
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }
}
