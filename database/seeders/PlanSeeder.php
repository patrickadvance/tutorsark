<?php

namespace Database\Seeders;

use App\Enums\ModuleEnum;
use App\Models\Module;
use App\Models\Plan;
// use App\Models\PlanPrice;
use Illuminate\Database\Seeder;
// use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    // ─── Module tiers (each tier adds on top of the previous) ───────────────

    private const BASIC_MODULES = [
        ModuleEnum::USER_MANAGEMENT,
        ModuleEnum::AUTHORIZATION_MANAGEMENT,
        ModuleEnum::STUDENT_MANAGEMENT,
        ModuleEnum::FEES_MANAGEMENT,
        ModuleEnum::SESSION_MANAGEMENT,
        ModuleEnum::CLASS_MANAGEMENT,
        ModuleEnum::SCHOOL_SYSTEM_SETTINGS,
        ModuleEnum::STAFF_MANAGEMENT,
        ModuleEnum::ATTENDANCE_MANAGEMENT,
        ModuleEnum::RESULT_MANAGEMENT,
        ModuleEnum::SUBJECT_MANAGEMENT,
        
    ];

    private const SCHOLAR_MODULES = [
        ...self::BASIC_MODULES,
        ModuleEnum::ADMISSION_MANAGEMENT,
        ModuleEnum::ID_CARD_MANAGEMENT,
        ModuleEnum::TIMETABLE_MANAGEMENT,
    ];

    private const PRESTIGE_MODULES = [
        ...self::SCHOLAR_MODULES,
        ModuleEnum::FORM_MANAGEMENT,
        ModuleEnum::DOCUMENT_MANAGEMENT,
    ];

    public function run(): void
    {
        // DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        // PlanPrice::truncate();
        // Plan::truncate();
        // DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // ─── Plans ──────────────────────────────────────────────────────────

        $plans = [

            // ── Basic ────────────────────────────────────────────────────────
            [
                'name'        => 'Basic',
                'slug'        => 'basic',
                'description' => 'Essential tools for small schools just getting started. Covers the core day-to-day operations.',
                'currency'    => 'NGN',
                'limits'      => [
                    'class_arms' => 10, 
                    'students' => null, 
                    'staff' => null, 
                    'storage_gb' => null
                ],
                'trial_days'  => 14,
                'is_active'   => true,
                'is_featured' => true,
                'sort_order'  => 1,
                'prices'      => [
                    'monthly' => ['amount' => 60_000,  'access_period' => 1],
                    'termly'  => ['amount' => 216_000, 'access_period' => 4],
                    'annual'  => ['amount' => 540_000, 'access_period' => 12],
                ],
                'modules' => self::BASIC_MODULES,
            ],

            // ── Scholar ──────────────────────────────────────────────────────
            [
                'name'        => 'Scholar',
                'slug'        => 'scholar',
                'description' => 'Core operations for growing schools. Covers all essential day-to-day management needs.',
                'currency'    => 'NGN',
                'limits'      => [
                    'class_arms' => 25, 
                    'students' => null, 
                    'staff' => null, 
                    'storage_gb' => null
                ],
                'trial_days'  => 14,
                'is_active'   => true,
                'is_featured' => true,
                'sort_order'  => 2,
                'prices'      => [
                    'monthly' => ['amount' => 90_000,  'access_period' => 1],
                    'termly'  => ['amount' => 324_000, 'access_period' => 4],
                    'annual'  => ['amount' => 810_000, 'access_period' => 12],
                ],
                'modules' => self::SCHOLAR_MODULES,
            ],

            // ── Prestige ─────────────────────────────────────────────────────
            [
                'name'        => 'Prestige',
                'slug'        => 'prestige',
                'description' => 'Full-suite platform access. Everything in Scholar plus advanced modules for ambitious schools.',
                'currency'    => 'NGN',
                'limits'      => [
                    'class_arms' => 50, 
                    'students' => null, 
                    'staff' => null, 
                    'storage_gb' => null
                ],
                'trial_days'  => 14,
                'is_active'   => true,
                'is_featured' => true,
                'sort_order'  => 3,
                'prices'      => [
                    'monthly' => ['amount' => 120_000,   'access_period' => 1],
                    'termly'  => ['amount' => 432_000,   'access_period' => 4],
                    'annual'  => ['amount' => 1_080_000, 'access_period' => 12],
                ],
                'modules' => self::PRESTIGE_MODULES,
            ],

        ];

        // ─── Insert ─────────────────────────────────────────────────────────

        foreach ($plans as $planData) {
            $prices  = $planData['prices'];
            $modules = $planData['modules'];
            unset($planData['prices'], $planData['modules']);

            $slug = $planData['slug'];
            $plan = Plan::updateOrCreate(['slug' => $slug], $planData);

            foreach ($prices as $cycle => $priceData) {
                $plan->prices()->updateOrCreate(
                    ['billing_cycle' => $cycle],
                    [
                        'amount'        => $priceData['amount'],
                        'access_period' => $priceData['access_period'],
                    ]
                );
            }

            // Resolve module slugs → IDs and attach via modulables
            $slugs = collect($modules)->map(fn($e) => \Illuminate\Support\Str::slug($e->value))->toArray();
            /** @var \Illuminate\Database\Eloquent\Builder<Module> $query */
            $query = Module::query();
            $moduleIds = $query->whereIn('slug', $slugs)->pluck('id');

            $plan->modules()->sync($moduleIds);
        }
    }
}

