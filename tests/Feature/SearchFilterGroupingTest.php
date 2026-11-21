<?php

use App\Enums\BillingCycle;
use App\Enums\PlatformRole;
use App\Enums\SubscriptionStatus;
use App\Http\Middleware\EnsureProfileIsComplete;
use App\Http\Middleware\EnsureSchoolIsSubscribed;
use App\Models\Module;
use App\Models\Plan;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use App\Modules\School\AdmissionManagement\Models\Admission;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use App\Modules\School\AdmissionManagement\Permissions\AdmissionPermissions;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Middleware\ScopeSessions;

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

it('keeps the session filter when searching admissions by applicant name', function () {
    $this->seed(PermissionSeeder::class);

    $school = School::factory()->create();
    tenancy()->initialize($school);

    $currentSession = AcademicSession::create(['name' => '2026/2027', 'year' => 2026]);
    $pastSession = AcademicSession::create(['name' => '2025/2026', 'year' => 2025]);

    foreach (['ADM-001' => $currentSession, 'ADM-002' => $pastSession] as $admissionNumber => $session) {
        $application = AdmissionApplication::create([
            'reference_code' => 'REF-'.$admissionNumber,
            'first_name' => 'Ada',
            'last_name' => 'Smith',
        ]);

        Admission::create([
            'admission_application_id' => $application->id,
            'admission_number' => $admissionNumber,
            'academic_session_id' => $session->id,
        ]);
    }

    setPermissionsTeamId($school->id);
    $user = User::factory()->create();
    $user->givePermissionTo(AdmissionPermissions::VIEW_ADMISSIONS->value);

    $response = $this->withoutMiddleware([
        PreventAccessFromCentralDomains::class,
        InitializeTenancyByDomain::class,
        ScopeSessions::class,
        EnsureProfileIsComplete::class,
        EnsureSchoolIsSubscribed::class,
        EnsureFeaturesAreActive::class,
    ])->actingAs($user)->get('/admission-management/admissions?'.http_build_query([
        'session' => $currentSession->id,
        'search' => 'smith',
    ]));

    $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->has('admissions.data', 1)
        ->where('admissions.data.0.admission_number', 'ADM-001')
    );

    tenancy()->end();
});

it('searches active modules case-insensitively', function () {
    Module::factory()->create(['name' => 'Library Management', 'slug' => 'library-test', 'active' => true]);
    Module::factory()->create(['name' => 'Transport Management', 'slug' => 'transport-test', 'active' => true]);

    $response = $this->getJson(route('modules.index', ['search' => 'LIBRARY']));

    $response->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.name', 'Library Management');
});
