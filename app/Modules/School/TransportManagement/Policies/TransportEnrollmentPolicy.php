<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Permissions\TransportEnrollmentPermissions;

class TransportEnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(TransportEnrollmentPermissions::VIEW_TRANSPORT_ENROLLMENTS->value);
    }

    public function view(User $user, TransportEnrollment $enrollment): bool
    {
        return $user->can(TransportEnrollmentPermissions::VIEW_TRANSPORT_ENROLLMENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(TransportEnrollmentPermissions::CREATE_TRANSPORT_ENROLLMENTS->value);
    }

    public function update(User $user, TransportEnrollment $enrollment): bool
    {
        return $user->can(TransportEnrollmentPermissions::EDIT_TRANSPORT_ENROLLMENTS->value);
    }

    public function delete(User $user, TransportEnrollment $enrollment): bool
    {
        return $user->can(TransportEnrollmentPermissions::DELETE_TRANSPORT_ENROLLMENTS->value);
    }
}
