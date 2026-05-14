<?php

namespace App\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum PlanPermissions: string implements ModelPermission
{
    case VIEW_PLANS   = 'plans.view';
    case CREATE_PLANS = 'plans.create';
    case EDIT_PLANS   = 'plans.edit';
    case DELETE_PLANS = 'plans.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_PLANS   => 'View subscription plans',
            self::CREATE_PLANS => 'Create new subscription plans',
            self::EDIT_PLANS   => 'Edit existing subscription plans',
            self::DELETE_PLANS => 'Delete subscription plans',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_PLANS,
            self::CREATE_PLANS,
            self::EDIT_PLANS,
            self::DELETE_PLANS => null,
        };
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return true;
    }
}
