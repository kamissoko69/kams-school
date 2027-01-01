<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\School;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function log(
        School $school,
        string $action,
        string $entityType,
        ?int $entityId,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): AuditLog {
        $request = app()->bound('request') ? request() : null;
        $userId = Auth::id();

        return AuditLog::create([
            'school_id' => $school->id,
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => mb_substr($description, 0, 255),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? mb_substr($request->userAgent(), 0, 255) : null,
        ]);
    }
}
