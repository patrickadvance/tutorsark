<?php

namespace App\Modules\Universal\FormManagement\Policies;

use App\Modules\Universal\FormManagement\Permissions\FormResponsePermissions;
use App\Models\User;
use App\Modules\Universal\FormManagement\Models\FormResponse;

class FormResponsePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(FormResponsePermissions::VIEW_FORM_RESPONSES->value);
    }

    public function view(User $user, FormResponse $formResponse): bool
    {
        if ($formResponse->submission?->submitted_by === $user->id) {
            return true;
        }

        return $user->hasPermissionTo(FormResponsePermissions::VIEW_FORM_RESPONSES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(FormResponsePermissions::CREATE_FORM_RESPONSES->value);
    }

    public function update(User $user, FormResponse $formResponse): bool
    {
        return $user->hasPermissionTo(FormResponsePermissions::EDIT_FORM_RESPONSES->value);
    }

    public function delete(User $user, FormResponse $formResponse): bool
    {
        return $user->hasPermissionTo(FormResponsePermissions::DELETE_FORM_RESPONSES->value);
    }

    public function restore(User $user, FormResponse $formResponse): bool
    {
        return $user->hasPermissionTo(FormResponsePermissions::CREATE_FORM_RESPONSES->value);
    }

    public function forceDelete(User $user, FormResponse $formResponse): bool
    {
        return false;
    }
}
