<?php

use App\Enums\SchoolRole;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| School API helpers
|--------------------------------------------------------------------------
|
| Requests in API tests go through the full tenant stack: the school is identified
| from its subdomain exactly as in production.
|
*/

/**
 * Create a school reachable on "{subdomain}.{APP_DOMAIN}".
 */
function schoolWithDomain(?string $subdomain = null): School
{
    $school = School::factory()->create();

    $school->domains()->create([
        'domain' => ($subdomain ?? 'school'.$school->id).'.'.config('app.domain'),
    ]);

    return $school;
}

/**
 * Run a callback inside a school's tenant context (permissions team included).
 */
function inSchool(School $school, Closure $callback): mixed
{
    tenancy()->initialize($school);
    setPermissionsTeamId($school->id);

    try {
        return $callback();
    } finally {
        tenancy()->end();
    }
}

/**
 * Create a member of the school holding the given system roles there.
 *
 * @param  list<SchoolRole>|SchoolRole  $roles
 */
function schoolMember(School $school, array|SchoolRole $roles = [], array $attributes = []): User
{
    $user = User::factory()->withoutTwoFactor()->create($attributes);
    $user->schools()->syncWithoutDetaching([$school->id]);

    inSchool($school, function () use ($user, $roles): void {
        foreach (is_array($roles) ? $roles : [$roles] as $role) {
            $user->assignRole($role->value);
        }
    });

    return $user->fresh();
}

/**
 * Absolute /api/v1 URL on the school's domain.
 */
function schoolApi(School $school, string $path): string
{
    return 'http://'.$school->domains()->value('domain').'/api/v1/'.ltrim($path, '/');
}

/**
 * Issue a Sanctum personal access token for the user.
 *
 * @param  list<string>  $abilities
 */
function apiToken(User $user, array $abilities = ['read', 'write']): string
{
    // Guards cache the authenticated user for the lifetime of the test application, so a
    // later request with a different token would otherwise run as the previous user.
    app('auth')->forgetGuards();

    return $user->createToken('test', $abilities)->plainTextToken;
}

/**
 * How many times the research experiment tests (E1, E2) run: RESEARCH_RUNS, default 1
 * (the proposal repeats them 3×; each run writes its own report).
 */
function researchRuns(): int
{
    return max(1, (int) (getenv('RESEARCH_RUNS') ?: 1));
}
