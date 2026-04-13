<?php

namespace App\Policies;

use App\Modules\School\DocumentManagement\Permissions\DocumentRequirementPermissions;
use App\Models\DocumentRequirement;
use App\Models\User;

class DocumentRequirementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(DocumentRequirementPermissions::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }

    public function view(User $user, DocumentRequirement $requirement): bool
    {
        return $user->hasPermissionTo(DocumentRequirementPermissions::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(DocumentRequirementPermissions::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }

    public function update(User $user, DocumentRequirement $requirement): bool
    {
        return $user->hasPermissionTo(DocumentRequirementPermissions::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }

    public function delete(User $user, DocumentRequirement $requirement): bool
    {
        return $user->hasPermissionTo(DocumentRequirementPermissions::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }
}
