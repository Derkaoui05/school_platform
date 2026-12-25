<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function log(
        ?User $actor,
        Model|string $auditable,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ipAddress = null,
    ): AuditLog {
        $type = $auditable instanceof Model ? $auditable->getMorphClass() : $auditable;
        $id = $auditable instanceof Model ? (string) $auditable->getKey() : '';

        return AuditLog::query()->create([
            'user_id' => $actor?->id,
            'auditable_type' => $type,
            'auditable_id' => $id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress ?? request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
