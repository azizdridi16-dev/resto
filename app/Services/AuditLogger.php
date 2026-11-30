<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Central logger for sensitive administrative actions (section 11 / 5.5).
 * Never stores passwords or other secrets.
 */
class AuditLogger
{
    public function log(string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
    {
        $user = auth()->user();

        try {
            \App\Models\AuditLog::create([
                'user_id' => $user?->id,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details' => $details,
                'ip' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            // Auditing must never break the main action.
            Log::warning('Audit log failed: ' . $e->getMessage());
        }
    }
}
