<?php

namespace App\Modules\School\SystemSettings\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\Modules\School\SystemSettings\Permissions\AuditLogPermissions;

/**
 * The audit trail is read-only for everyone; only holders of audit-logs.view may read it.
 */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(AuditLogPermissions::VIEW_AUDIT_LOGS->value);
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
