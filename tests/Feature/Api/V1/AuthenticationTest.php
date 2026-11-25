<?php

/**
 * /api/v1 authentication (Laravel Sanctum) and application-level tenant isolation (E1).
 */

use App\Enums\SchoolRole;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->school = schoolWithDomain('alpha');
    $this->otherSchool = schoolWithDomain('beta');

    $this->teacher = schoolMember($this->school, SchoolRole::TEACHER, ['password' => bcrypt('secret-password')]);
});

it('issues a token to a member of the school', function () {
    $response = $this->postJson(schoolApi($this->school, 'auth/token'), [
        'email' => $this->teacher->email,
        'password' => 'secret-password',
        'device_name' => 'phpunit',
    ]);

    $response->assertCreated()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('abilities', ['read', 'write']);

    expect($response->json('access_token'))->toMatch('/^\d+\|'.preg_quote(config('sanctum.token_prefix'), '/').'/');

    $this->getJson(schoolApi($this->school, 'me'), ['Authorization' => 'Bearer '.$response->json('access_token')])
        ->assertOk()
        ->assertJsonPath('data.email', $this->teacher->email)
        ->assertJsonPath('data.roles', ['teacher']);
});

it('issues read-only tokens when asked', function () {
    $this->postJson(schoolApi($this->school, 'auth/token'), [
        'email' => $this->teacher->email,
        'password' => 'secret-password',
        'device_name' => 'phpunit',
        'abilities' => ['read'],
    ])->assertCreated()->assertJsonPath('abilities', ['read']);
});

it('rejects invalid credentials', function () {
    $this->postJson(schoolApi($this->school, 'auth/token'), [
        'email' => $this->teacher->email,
        'password' => 'wrong-password',
        'device_name' => 'phpunit',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('does not issue a token for a school the user does not belong to', function () {
    $this->postJson(schoolApi($this->otherSchool, 'auth/token'), [
        'email' => $this->teacher->email,
        'password' => 'secret-password',
        'device_name' => 'phpunit',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');

    expect(PersonalAccessToken::count())->toBe(0);
});

it('requires a valid two-factor code when 2FA is enabled', function () {
    $google2fa = app(Google2FA::class);
    $secret = $google2fa->generateSecretKey();

    $this->teacher->forceFill([
        'two_factor_secret' => encrypt($secret),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $credentials = ['email' => $this->teacher->email, 'password' => 'secret-password', 'device_name' => 'phpunit'];

    $this->postJson(schoolApi($this->school, 'auth/token'), $credentials)
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    $this->postJson(schoolApi($this->school, 'auth/token'), [...$credentials, 'code' => '000000'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    $this->postJson(schoolApi($this->school, 'auth/token'), [...$credentials, 'code' => $google2fa->getCurrentOtp($secret)])
        ->assertCreated();
});

it('rejects requests without a token', function () {
    $this->getJson(schoolApi($this->school, 'me'))->assertUnauthorized();
});

it('rejects a tampered token', function () {
    $token = apiToken($this->teacher);

    $this->getJson(schoolApi($this->school, 'me'), ['Authorization' => 'Bearer '.$token.'x'])->assertUnauthorized();
    $this->getJson(schoolApi($this->school, 'me'), ['Authorization' => 'Bearer 1|forged'])->assertUnauthorized();
});

it('rejects a valid token presented on another school domain', function () {
    $token = apiToken($this->teacher);

    // The User SchoolScope hides non-members inside a tenant, so the token's owner cannot
    // even be resolved on another school's domain: the request is unauthenticated.
    $this->getJson(schoolApi($this->otherSchool, 'me'), ['Authorization' => 'Bearer '.$token])
        ->assertUnauthorized();
});

it('blocks authenticated users who are not members of the school', function () {
    $outsider = User::factory()->withoutTwoFactor()->create();

    // Defence in depth: even if a non-member is authenticated (e.g. a session on the
    // central domain), the membership middleware refuses access to the school API.
    $this->actingAs($outsider)
        ->getJson(schoolApi($this->school, 'me'))
        ->assertForbidden();
});

it('rejects expired tokens', function () {
    $token = $this->teacher->createToken('expired', ['read'], now()->subMinute())->plainTextToken;

    $this->getJson(schoolApi($this->school, 'me'), ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
});

it('limits read-only tokens to safe methods', function () {
    $token = apiToken($this->teacher, ['read']);
    $headers = ['Authorization' => 'Bearer '.$token];

    $this->getJson(schoolApi($this->school, 'me'), $headers)->assertOk();
    $this->postJson(schoolApi($this->school, 'announcements'), [], $headers)->assertForbidden();
    $this->deleteJson(schoolApi($this->school, 'auth/token'), [], $headers)->assertForbidden();
});

it('revokes the current token', function () {
    $token = apiToken($this->teacher);
    $headers = ['Authorization' => 'Bearer '.$token];

    $this->deleteJson(schoolApi($this->school, 'auth/token'), [], $headers)->assertNoContent();

    expect(PersonalAccessToken::count())->toBe(0);

    app('auth')->forgetGuards();

    $this->getJson(schoolApi($this->school, 'me'), $headers)->assertUnauthorized();
});

it('only exposes roles held in the requested school', function () {
    $member = schoolMember($this->school, SchoolRole::PARENT);
    $member->schools()->attach($this->otherSchool->id);
    inSchool($this->otherSchool, fn () => $member->assignRole(SchoolRole::SCHOOL_ADMIN->value));

    $token = apiToken(User::find($member->id));

    $this->getJson(schoolApi($this->school, 'me'), ['Authorization' => 'Bearer '.$token])
        ->assertOk()
        ->assertJsonPath('data.roles', ['parent']);
});

it('limits token requests to five per minute by default', function () {
    $attempt = fn () => $this->postJson(schoolApi($this->school, 'auth/token'), [
        'email' => $this->teacher->email,
        'password' => 'wrong-password',
        'device_name' => 'phpunit',
    ]);

    foreach (range(1, 5) as $ignored) {
        $attempt()->assertUnprocessable();
    }

    $attempt()->assertTooManyRequests();
});

it('lifts the token request limit when it is configured as 0 (load testing only)', function () {
    config(['services.api_token.rate_limit' => 0]);

    foreach (range(1, 8) as $ignored) {
        $this->postJson(schoolApi($this->school, 'auth/token'), [
            'email' => $this->teacher->email,
            'password' => 'secret-password',
            'device_name' => 'phpunit',
        ])->assertCreated();
    }
});
