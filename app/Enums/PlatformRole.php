<?php

namespace App\Enums;

use App\Contracts\SystemRole;

enum PlatformRole: string implements SystemRole
{
    // Platform Administration
    case SUPER_ADMIN = 'super-admin';
    case PLATFORM_ADMIN = 'platform-admin';

    // Technical
    case DEVELOPER = 'developer';
    case SYSTEM_ADMIN = 'system-admin';

    // Support & Operations
    case CUSTOMER_SUPPORT = 'customer-support';
    case BILLING_MANAGER = 'billing-manager';
    case CONTENT_MANAGER = 'content-manager';

    /**
     * Get the display label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::PLATFORM_ADMIN => 'Platform Admin',
            self::DEVELOPER => 'Developer',
            self::SYSTEM_ADMIN => 'System Administrator',
            self::CUSTOMER_SUPPORT => 'Customer Support',
            self::BILLING_MANAGER => 'Billing Manager',
            self::CONTENT_MANAGER => 'Content Manager',
        };
    }

    /**
     * Get the role description.
     */
    public function description(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Full access to all platform features, settings, and data',
            self::PLATFORM_ADMIN => 'Administrative access to platform-wide settings and school management',
            self::DEVELOPER => 'Develops, maintains, and debugs platform features and integrations',
            self::SYSTEM_ADMIN => 'Manages server infrastructure, deployments, and system monitoring',
            self::CUSTOMER_SUPPORT => 'Assists customers with inquiries, onboarding, and general support',
            self::BILLING_MANAGER => 'Manages billing, invoicing, and payment processing',
            self::CONTENT_MANAGER => 'Creates and manages educational content and resources',
        };
    }

    /**
     * Get all roles as an array.
     *
     * @return array<string, string>
     */
    public static function toArray(): array
    {
        return array_reduce(
            self::cases(),
            fn ($carry, $case) => $carry + [$case->value => $case->label()],
            []
        );
    }

    /**
     * All platform roles are directly assigned.
     */
    public function grantMode(): RoleGrantMode
    {
        return RoleGrantMode::Direct;
    }

    /**
     * Platform roles always belong to TutorsArk staff.
     */
    public function isPlatform(): bool
    {
        return true;
    }
}
