<?php

namespace App\Policies;

use App\Permissions\ReviewPermissions;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(ReviewPermissions::VIEW_REVIEWS->value);
    }

    public function view(User $user, Review $review): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function update(User $user, Review $review): bool
    {
        return (int) $user->id === (int) $review->reviewer_id
            || $user->hasPermissionTo(ReviewPermissions::EDIT_REVIEWS->value);
    }

    public function delete(User $user, Review $review): bool
    {
        return (int) $user->id === (int) $review->reviewer_id
            || $user->hasPermissionTo(ReviewPermissions::DELETE_REVIEWS->value);
    }

    public function restore(User $user, Review $review): bool
    {
        return $user->hasPermissionTo(ReviewPermissions::DELETE_REVIEWS->value);
    }

    public function forceDelete(User $user, Review $review): bool
    {
        return false;
    }
}
