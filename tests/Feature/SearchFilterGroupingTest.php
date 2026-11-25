<?php

use App\Enums\BillingCycle;
use App\Enums\PlatformRole;
use App\Enums\SubscriptionStatus;
use App\Models\Module;
use App\Models\Plan;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia;

it('keeps the status filter when searching subscriptions by plan name', function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    setPermissionsTeamId(null);
    $staff = User::factory()->create();
    $staff->assignRole(PlatformRole::SUPER_ADMIN->value);

    $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro-test']);

    foreach ([SubscriptionStatus::ACTIVE, SubscriptionStatus::CANCELLED] as $status) {
        Subscription::create([
            'school_id' => School::factory()->create()->id,
            'plan_id' => $plan->id,
            'status' => $status->value,
            'billing_cycle' => BillingCycle::MONTHLY->value,
        ]);
    }

    $response = $this->actingAs($staff)->get(route('staff.subscriptions.index', [
        'status' => SubscriptionStatus::ACTIVE->value,
        'search' => 'pro',
    ]));

    $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->has('subscriptions.data', 1)
        ->where('subscriptions.data.0.status', SubscriptionStatus::ACTIVE->value)
    );
});

it('searches active modules case-insensitively', function () {
    Module::factory()->create(['name' => 'Library Management', 'slug' => 'library-test', 'active' => true]);
    Module::factory()->create(['name' => 'Transport Management', 'slug' => 'transport-test', 'active' => true]);

    $response = $this->getJson(route('modules.index', ['search' => 'LIBRARY']));

    $response->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.name', 'Library Management');
});
