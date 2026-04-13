<?php

namespace App\Modules\Universal\FormManagement\Policies;

use App\Modules\Universal\FormManagement\Permissions\FormFieldPermissions;
use App\Models\User;
use App\Modules\Universal\FormManagement\Models\FormField;

class FormFieldPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(FormFieldPermissions::VIEW_FORM_FIELDS->value);
    }

    public function view(User $user, FormField $formField): bool
    {
        return $user->hasPermissionTo(FormFieldPermissions::VIEW_FORM_FIELDS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(FormFieldPermissions::EDIT_FORM_FIELDS->value);
    }

    public function update(User $user, FormField $formField): bool
    {
        return $user->hasPermissionTo(FormFieldPermissions::EDIT_FORM_FIELDS->value);
    }

    public function delete(User $user, FormField $formField): bool
    {
        return $user->hasPermissionTo(FormFieldPermissions::EDIT_FORM_FIELDS->value);
    }

    public function restore(User $user, FormField $formField): bool
    {
        return $user->hasPermissionTo(FormFieldPermissions::EDIT_FORM_FIELDS->value);
    }

    public function forceDelete(User $user, FormField $formField): bool
    {
        return false;
    }
}
