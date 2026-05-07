<?php

namespace App\Modules\School\SubscriptionManagement\Permissions;

use App\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum SchoolSubscriptionPermissions: string implements ModulePermission
{
    case VIEW_SUBSCRIPTION   = 'school-subscription.view';
    case MANAGE_SUBSCRIPTION = 'school-subscription.manage';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SUBSCRIPTION   => 'View school subscription details, plan history, and invoices',
            self::MANAGE_SUBSCRIPTION => 'Subscribe to plans, switch plans, renew, and cancel subscriptions',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::SUBSCRIPTION_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return match ($this) {
            self::VIEW_SUBSCRIPTION => true,
            default                 => false,
        };
    }

    public function isPlatform(): bool
    {
        return false;
    }
}