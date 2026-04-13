<?php

namespace App\Modules\School\SessionManagement\Policies;

use App\Modules\School\SessionManagement\Permissions\TermPermissions;
use App\Models\User;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Models\Term;

class TermPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(TermPermissions::VIEW_TERMS->value);
    }

    public function view(User $user, Term $term): bool
    {
        return $user->hasPermissionTo(TermPermissions::VIEW_TERMS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(TermPermissions::CREATE_TERMS->value);
    }

    public function update(User $user, Term $term): bool
    {
        return $user->hasPermissionTo(TermPermissions::EDIT_TERMS->value);
    }

    public function delete(User $user, Term $term): bool
    {
        if (!$user->hasPermissionTo(TermPermissions::DELETE_TERMS->value)) {
            return false;
        }

        if ($term->status === TermStatus::COMPLETED) {
            return false;
        }

        return true;
    }

    public function restore(User $user, Term $term): bool
    {
        return $user->hasPermissionTo(TermPermissions::CREATE_TERMS->value);
    }

    public function forceDelete(User $user, Term $term): bool
    {
        return false;
    }

    public function activate(User $user, Term $term): bool
    {
        return $user->hasPermissionTo(TermPermissions::ACTIVATE_TERMS->value);
    }
}

