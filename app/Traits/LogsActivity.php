<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait LogsActivity
{
    /**
     * Record a system action in the audit logs.
     *
     * @param string $action
     * @param string|null $description
     * @param mixed $model
     * @param array|null $oldValues
     * @param array|null $newValues
     */
    public function logActivity(string $action, ?string $description = null, $model = null, ?array $oldValues = null, ?array $newValues = null)
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model_type' => $model ? get_class($model) : null,
            'model_id' => $model ? $model->id : null,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
