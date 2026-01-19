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
            static::SUPER_ADMIN => 'Super Admin',
            static::PLATFORM_ADMIN => 'Platform Admin',
            
            // Business Operations
            static::BUSINESS_MANAGER => 'Business Manager',
            static::SALES_MANAGER => 'Sales Manager',
            static::ACCOUNT_MANAGER => 'Account Manager',
            
            // Technical & Support
            static::TECH_SUPPORT => 'Technical Support',
            static::CUSTOMER_SUPPORT => 'Customer Support',
            static::DEVELOPER => 'Developer',
            static::SYSTEM_ADMIN => 'System Administrator',
            
            // Content & Training
            static::CONTENT_MANAGER => 'Content Manager',
            static::TRAINING_COORDINATOR => 'Training Coordinator',
            
            // Financial & Billing
            static::BILLING_MANAGER => 'Billing Manager',
            static::FINANCIAL_ANALYST => 'Financial Analyst',
            
            // Compliance & Security
            static::COMPLIANCE_OFFICER => 'Compliance Officer',
            static::SECURITY_AUDITOR => 'Security Auditor',
        };
    }

    /**
     * Get the role description.
     */
    public function description(): string
    {
        return match ($this) {
            // Platform Administration
            static::SUPER_ADMIN => 'Full access to all platform features, settings, and data',
            static::PLATFORM_ADMIN => 'Administrative access to platform-wide settings and school management',
            
            // Business Operations
            static::BUSINESS_MANAGER => 'Manages business operations, partnerships, and growth strategies',
            static::SALES_MANAGER => 'Oversees sales activities, client acquisition, and subscription management',
            static::ACCOUNT_MANAGER => 'Manages client accounts, relationships, and renewals',
            
            // Technical & Support
            static::TECH_SUPPORT => 'Provides technical assistance to schools and resolves platform issues',
            static::CUSTOMER_SUPPORT => 'Assists customers with inquiries, onboarding, and general support',
            static::DEVELOPER => 'Develops, maintains, and debugs platform features and integrations',
            static::SYSTEM_ADMIN => 'Manages server infrastructure, deployments, and system monitoring',
            
            // Content & Training
            static::CONTENT_MANAGER => 'Creates and manages educational content and resources',
            static::TRAINING_COORDINATOR => 'Coordinates training sessions and educational programs for schools',
            
            // Financial & Billing
            static::BILLING_MANAGER => 'Manages billing, invoicing, and payment processing',
            static::FINANCIAL_ANALYST => 'Analyzes financial data, generates reports, and tracks revenue',
            
            // Compliance & Security
            static::COMPLIANCE_OFFICER => 'Ensures platform compliance with regulations and data protection laws',
            static::SECURITY_AUDITOR => 'Conducts security audits, monitors threats, and ensures data security',
        };
    }

    /**
     * Get the role category.
     */
    public function category(): string
    {
        return match ($this) {
            static::SUPER_ADMIN,
            static::PLATFORM_ADMIN => 'Platform Administration',
            
            static::BUSINESS_MANAGER,
            static::SALES_MANAGER,
            static::ACCOUNT_MANAGER => 'Business Operations',
            
            static::TECH_SUPPORT,
            static::CUSTOMER_SUPPORT,
            static::DEVELOPER,
            static::SYSTEM_ADMIN => 'Technical & Support',
            
            static::CONTENT_MANAGER,
            static::TRAINING_COORDINATOR => 'Content & Training',
            
            static::BILLING_MANAGER,
            static::FINANCIAL_ANALYST => 'Financial & Billing',
            
            static::COMPLIANCE_OFFICER,
            static::SECURITY_AUDITOR => 'Compliance & Security',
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
            static::cases(),
            fn($carry, $case) => $carry + [$case->value => $case->label()],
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
        foreach (static::cases() as $role) {
            $category = $role->category();
            if (!isset($grouped[$category])) {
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
