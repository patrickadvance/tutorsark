<?php

namespace App\Modules\School\SessionManagement\Policies;

use App\Models\User;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Models\Term;

class TermPolicy
{
    /**
     * Determine whether the user can view any terms.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('terms.view');
    }

    /**
     * Determine whether the user can view the term.
     */
    public function view(User $user, Term $term): bool
    {
        return $user->hasPermissionTo('terms.view');
    }

    /**
     * Determine whether the user can create terms.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('terms.create');
    }

    /**
     * Determine whether the user can update the term.
     */
    public function update(User $user, Term $term): bool
    {
        return $user->hasPermissionTo('terms.edit');
    }

    /**
     * Determine whether the user can delete the term.
     */
    public function delete(User $user, Term $term): bool
    {
        if(!$user->hasPermissionTo('terms.delete')){
            return false;
        }

        if ($term->status === TermStatus::COMPLETED) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can restore the term.
     */
    public function restore(User $user, Term $term): bool
    {
        return $user->hasPermissionTo('terms.create');
    }

    /**
     * Determine whether the user can permanently delete the term.
     */
    public function forceDelete(User $user, Term $term): bool
    {
        return false;
    }

    /**
     * Determine whether the user can set this term as current.
     */
    public function activate(User $user, Term $term): bool
    {
        return $user->hasPermissionTo('terms.activate');
    }
}

