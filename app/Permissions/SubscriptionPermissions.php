<?php

namespace App\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum SubscriptionPermissions: string implements ModelPermission
{
    // Platform — TutorsArk staff managing school subscriptions
    case VIEW_SUBSCRIPTIONS   = 'subscriptions.view';
    case CREATE_SUBSCRIPTIONS = 'subscriptions.create';
    case EDIT_SUBSCRIPTIONS   = 'subscriptions.edit';
    case DELETE_SUBSCRIPTIONS = 'subscriptions.delete';

    // School — school users managing their own subscription
    case VIEW_SUBSCRIPTION   = 'school-subscription.view';
    case MANAGE_SUBSCRIPTION = 'school-subscription.manage';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_SUBSCRIPTIONS   => 'View school subscriptions',
            self::CREATE_SUBSCRIPTIONS => 'Create subscriptions for schools',
            self::EDIT_SUBSCRIPTIONS   => 'Edit and update school subscriptions',
            self::DELETE_SUBSCRIPTIONS => 'Delete school subscriptions',
            self::VIEW_SUBSCRIPTION    => 'View school subscription details, plan history, and invoices',
            self::MANAGE_SUBSCRIPTION  => 'Subscribe to plans, switch plans, renew, and cancel subscriptions',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_SUBSCRIPTION,
            self::MANAGE_SUBSCRIPTION  => ModuleEnum::SUBSCRIPTION_MANAGEMENT,
            self::VIEW_SUBSCRIPTIONS,
            self::CREATE_SUBSCRIPTIONS,
            self::EDIT_SUBSCRIPTIONS,
            self::DELETE_SUBSCRIPTIONS => null,
        };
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
        return match ($this) {
            self::VIEW_SUBSCRIPTIONS,
            self::CREATE_SUBSCRIPTIONS,
            self::EDIT_SUBSCRIPTIONS,
            self::DELETE_SUBSCRIPTIONS => true,
            self::VIEW_SUBSCRIPTION,
            self::MANAGE_SUBSCRIPTION  => false,
        };
    }
}
