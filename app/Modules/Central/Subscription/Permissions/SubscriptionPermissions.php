<?php

namespace App\Modules\Central\Subscription\Permissions;

use App\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum SubscriptionPermissions: string implements ModulePermission
{
    case VIEW_SUBSCRIPTIONS   = 'subscriptions.view';
    case CREATE_SUBSCRIPTIONS = 'subscriptions.create';
    case EDIT_SUBSCRIPTIONS   = 'subscriptions.edit';
    case DELETE_SUBSCRIPTIONS = 'subscriptions.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SUBSCRIPTIONS   => 'View school subscriptions',
            self::CREATE_SUBSCRIPTIONS => 'Create subscriptions for schools',
            self::EDIT_SUBSCRIPTIONS   => 'Edit and update school subscriptions',
            self::DELETE_SUBSCRIPTIONS => 'Delete school subscriptions',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::SUBSCRIPTION_MANAGEMENT;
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