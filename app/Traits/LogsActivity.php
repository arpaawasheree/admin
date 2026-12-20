<?php

namespace App\Traits;

use App\Models\ActivityLog;

trait LogsActivity
{
    // Catat aksi ADMIN saja. Jangan pernah memakai ini untuk data aspirasi.
    protected function logActivity(string $action, $subject = null): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject->id ?? null,
            'ip' => request()->ip(),
        ]);
    }
}
