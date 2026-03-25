<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\DocumentRequirement;
use App\Models\User;

class DocumentRequirementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }

    public function view(User $user, DocumentRequirement $requirement): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }

    public function update(User $user, DocumentRequirement $requirement): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }

    public function delete(User $user, DocumentRequirement $requirement): bool
    {
        return $user->hasPermissionTo(PermissionEnum::MANAGE_DOCUMENT_REQUIREMENTS->value);
    }
}
