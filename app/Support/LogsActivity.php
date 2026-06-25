<?php

namespace App\Support;

use App\Models\ActivityLog;

class LogsActivity
{
    public static function record(
        string $module,
        string $action,
        string $description,
        ?string $subjectType = null,
        ?string $subjectId = null
    ): void {
        if (! auth()->check()) {
            return;
        }

        try {
            ActivityLog::create([
                'hr_user_id'   => auth()->id(),
                'module'       => $module,
                'action'       => $action,
                'description'  => $description,
                'subject_type' => $subjectType,
                'subject_id'   => $subjectId,
                'ip_address'   => request()->ip(),
                'created_at'   => now(),
            ]);
        } catch (\Throwable) {
            // kegagalan log tidak break request utama
        }
    }
}
