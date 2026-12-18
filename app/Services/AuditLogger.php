<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class AuditLogger
{
    public static function record(string $action, ?Model $subject = null, array $meta = [], ?int $schoolId = null): void
    {
        try {
            AuditLog::create([
                'school_id' => $schoolId ?? Tenant::id(),
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'meta' => $meta ?: null,
                'ip' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}