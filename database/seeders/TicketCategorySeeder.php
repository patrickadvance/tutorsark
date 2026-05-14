<?php

namespace Database\Seeders;

use App\Modules\Universal\SupportManagement\Models\TicketCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TicketCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name'        => 'General Inquiry',
                'description' => 'General questions and inquiries about the platform.',
                'icon'        => 'help-circle',
                'color'       => '#6366f1',
                'sort_order'  => 1,
            ],
            [
                'name'        => 'Technical Support',
                'description' => 'Issues with platform features, errors, or unexpected behaviour.',
                'icon'        => 'wrench',
                'color'       => '#f59e0b',
                'sort_order'  => 2,
            ],
            [
                'name'        => 'Billing & Subscriptions',
                'description' => 'Questions about invoices, payments, plan upgrades, or cancellations.',
                'icon'        => 'credit-card',
                'color'       => '#10b981',
                'sort_order'  => 3,
            ],
            [
                'name'        => 'Account & Access',
                'description' => 'Help with login, password resets, permissions, or user accounts.',
                'icon'        => 'user-circle',
                'color'       => '#3b82f6',
                'sort_order'  => 4,
            ],
            [
                'name'        => 'Data & Reports',
                'description' => 'Questions about data exports, reports, or data integrity.',
                'icon'        => 'bar-chart-2',
                'color'       => '#8b5cf6',
                'sort_order'  => 5,
            ],
            [
                'name'        => 'Feature Request',
                'description' => 'Suggestions for new features or improvements to existing ones.',
                'icon'        => 'lightbulb',
                'color'       => '#f97316',
                'sort_order'  => 6,
            ],
        ];

        foreach ($categories as $data) {
            TicketCategory::firstOrCreate(
                ['slug' => Str::slug($data['name'])],
                array_merge($data, ['is_active' => true])
            );
        }
    }
}
