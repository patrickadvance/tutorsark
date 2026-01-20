<?php

namespace App\Enums;

enum RoleEnum: string
{
    // Platform Administration
    case SUPER_ADMIN = 'super-admin';
    case PLATFORM_ADMIN = 'platform-admin';

    // Business Operations
    case BUSINESS_MANAGER = 'business-manager';
    case SALES_MANAGER = 'sales-manager';
    case ACCOUNT_MANAGER = 'account-manager';

    // Technical & Support
    case TECH_SUPPORT = 'tech-support';
    case CUSTOMER_SUPPORT = 'customer-support';
    case DEVELOPER = 'developer';
    case SYSTEM_ADMIN = 'system-admin';

    // Content & Training
    case CONTENT_MANAGER = 'content-manager';
    case TRAINING_COORDINATOR = 'training-coordinator';

    // Financial & Billing
    case BILLING_MANAGER = 'billing-manager';
    case FINANCIAL_ANALYST = 'financial-analyst';

    // Compliance & Security
    case COMPLIANCE_OFFICER = 'compliance-officer';
    case SECURITY_AUDITOR = 'security-auditor';

    /**
     * Get the display label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            // Platform Administration
            self::SUPER_ADMIN => 'Super Admin',
            self::PLATFORM_ADMIN => 'Platform Admin',

            // Business Operations
            self::BUSINESS_MANAGER => 'Business Manager',
            self::SALES_MANAGER => 'Sales Manager',
            self::ACCOUNT_MANAGER => 'Account Manager',

            // Technical & Support
            self::TECH_SUPPORT => 'Technical Support',
            self::CUSTOMER_SUPPORT => 'Customer Support',
            self::DEVELOPER => 'Developer',
            self::SYSTEM_ADMIN => 'System Administrator',

            // Content & Training
            self::CONTENT_MANAGER => 'Content Manager',
            self::TRAINING_COORDINATOR => 'Training Coordinator',

            // Financial & Billing
            self::BILLING_MANAGER => 'Billing Manager',
            self::FINANCIAL_ANALYST => 'Financial Analyst',

            // Compliance & Security
            self::COMPLIANCE_OFFICER => 'Compliance Officer',
            self::SECURITY_AUDITOR => 'Security Auditor',
        };
    }

    /**
     * Get the role description.
     */
    public function description(): string
    {
        return match ($this) {
            // Platform Administration
            self::SUPER_ADMIN => 'Full access to all platform features, settings, and data',
            self::PLATFORM_ADMIN => 'Administrative access to platform-wide settings and school management',

            // Business Operations
            self::BUSINESS_MANAGER => 'Manages business operations, partnerships, and growth strategies',
            self::SALES_MANAGER => 'Oversees sales activities, client acquisition, and subscription management',
            self::ACCOUNT_MANAGER => 'Manages client accounts, relationships, and renewals',

            // Technical & Support
            self::TECH_SUPPORT => 'Provides technical assistance to schools and resolves platform issues',
            self::CUSTOMER_SUPPORT => 'Assists customers with inquiries, onboarding, and general support',
            self::DEVELOPER => 'Develops, maintains, and debugs platform features and integrations',
            self::SYSTEM_ADMIN => 'Manages server infrastructure, deployments, and system monitoring',

            // Content & Training
            self::CONTENT_MANAGER => 'Creates and manages educational content and resources',
            self::TRAINING_COORDINATOR => 'Coordinates training sessions and educational programs for schools',

            // Financial & Billing
            self::BILLING_MANAGER => 'Manages billing, invoicing, and payment processing',
            self::FINANCIAL_ANALYST => 'Analyzes financial data, generates reports, and tracks revenue',

            // Compliance & Security
            self::COMPLIANCE_OFFICER => 'Ensures platform compliance with regulations and data protection laws',
            self::SECURITY_AUDITOR => 'Conducts security audits, monitors threats, and ensures data security',
        };
    }

    /**
     * Get the role category.
     */
    public function category(): string
    {
        return match ($this) {
            self::SUPER_ADMIN,
            self::PLATFORM_ADMIN => 'Platform Administration',

            self::BUSINESS_MANAGER,
            self::SALES_MANAGER,
            self::ACCOUNT_MANAGER => 'Business Operations',

            self::TECH_SUPPORT,
            self::CUSTOMER_SUPPORT,
            self::DEVELOPER,
            self::SYSTEM_ADMIN => 'Technical & Support',

            self::CONTENT_MANAGER,
            self::TRAINING_COORDINATOR => 'Content & Training',

            self::BILLING_MANAGER,
            self::FINANCIAL_ANALYST => 'Financial & Billing',

            self::COMPLIANCE_OFFICER,
            self::SECURITY_AUDITOR => 'Compliance & Security',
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
     * Get all roles grouped by category.
     *
     * @return array<string, array>
     */
    public static function groupedByCategory(): array
    {
        $grouped = [];
        foreach (self::cases() as $role) {
            $category = $role->category();
            if (! isset($grouped[$category])) {
                $grouped[$category] = [];
            }
            $grouped[$category][] = [
                'name' => $role->value,
                'label' => $role->label(),
                'description' => $role->description(),
            ];
        }

        return $grouped;
    }
}
