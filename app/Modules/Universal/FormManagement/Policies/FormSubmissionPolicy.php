<?php

namespace App\Modules\Universal\FormManagement\Policies;

use App\Modules\Universal\FormManagement\Permissions\FormSubmissionPermissions;
use App\Models\User;
use App\Modules\Universal\FormManagement\Models\FormSubmission;

class FormSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(FormSubmissionPermissions::VIEW_FORM_SUBMISSIONS->value);
    }

    public function view(User $user, FormSubmission $formSubmission): bool
    {
        if ($formSubmission->submitted_by === $user->id) {
            return true;
        }

        return $user->hasPermissionTo(FormSubmissionPermissions::VIEW_FORM_SUBMISSIONS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(FormSubmissionPermissions::CREATE_FORM_SUBMISSIONS->value);
    }

    public function update(User $user, FormSubmission $formSubmission): bool
    {
        return $user->hasPermissionTo(FormSubmissionPermissions::EDIT_FORM_SUBMISSIONS->value);
    }

    public function delete(User $user, FormSubmission $formSubmission): bool
    {
        return $user->hasPermissionTo(FormSubmissionPermissions::DELETE_FORM_SUBMISSIONS->value);
    }

    public function restore(User $user, FormSubmission $formSubmission): bool
    {
        return $user->hasPermissionTo(FormSubmissionPermissions::CREATE_FORM_SUBMISSIONS->value);
    }

    public function forceDelete(User $user, FormSubmission $formSubmission): bool
    {
        return false;
    }
}
