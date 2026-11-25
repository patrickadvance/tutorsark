<?php

use App\Models\Domain;
use App\Models\School;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertStatus(200);
});

test('new users can register a school', function () {
    $this->seed(PermissionSeeder::class);

    $response = $this->post(route('register.store'), [
        'school_name' => 'Test Academy',
        'subdomain' => 'test-academy',
        'school_phone' => '08012345678',
        'school_email' => 'office@test-academy.example',
        'school_address' => '1 Test Road, Abuja',
        'school_divisions' => ['primary', 'junior_secondary'],
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $domain = 'test-academy.'.config('app.domain', 'localhost');
    $user = User::withoutGlobalScopes()->where('email', 'test@example.com')->firstOrFail();
    $school = School::where('name', 'Test Academy')->firstOrFail();

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect((config('app.secure') ? 'https://' : 'http://').$domain.'/dashboard');

    expect(Domain::where('domain', $domain)->value('tenant_id'))->toBe($school->id)
        ->and($school->school_admin_id)->toBe($user->id)
        ->and($user->current_school_id)->toBe($school->id);
});
