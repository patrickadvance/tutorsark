<?php

namespace App\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum ReviewPermissions: string implements ModulePermission
{
    case VIEW_REVIEWS   = 'reviews.view';
    case CREATE_REVIEWS = 'reviews.create';
    case EDIT_REVIEWS   = 'reviews.edit';
    case DELETE_REVIEWS = 'reviews.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_REVIEWS   => 'View all reviews',
            self::CREATE_REVIEWS => 'Create reviews',
            self::EDIT_REVIEWS   => 'Edit any review',
            self::DELETE_REVIEWS => 'Delete any review',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::SCHOOL_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            self::EDIT_REVIEWS,
            self::DELETE_REVIEWS => true,
            default => false,
        };
    }
}
