<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogger
{
    public static function record(Request $request, string $action, ?string $entityType = null, ?int $entityId = null, array $old = [], array $new = [], ?int $businessId = null): void
    {
        $user = $request->user();
        AuditLog::create([
            'actor_id' => $user?->id,
            'business_id' => $businessId ?? $user?->business_id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 250),
        ]);
    }
}
