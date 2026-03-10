<?php

namespace App\Modules\Universal\FormManagement\Policies;

use App\Models\User;
use App\Modules\Universal\FormManagement\Models\FormSubmission;

class FormSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('form_submissions.view');
    }

    public function view(User $user, FormSubmission $formSubmission): bool
    {
        if ($formSubmission->submitted_by === $user->id) {
            return true;
        }

        return $user->hasPermissionTo('form_submissions.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('form_submissions.create');
    }

    public function update(User $user, FormSubmission $formSubmission): bool
    {
        return $user->hasPermissionTo('form_submissions.edit');
    }

    public function delete(User $user, FormSubmission $formSubmission): bool
    {
        return $user->hasPermissionTo('form_submissions.delete');
    }

    public function restore(User $user, FormSubmission $formSubmission): bool
    {
        return $user->hasPermissionTo('form_submissions.create');
    }

    public function forceDelete(User $user, FormSubmission $formSubmission): bool
    {
        return false;
    }
}
