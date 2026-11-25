<?php

/**
 * E1 (long-lived workers) — no tenant context may leak between requests served by one
 * Laravel Octane worker.
 *
 * Requests run through Octane's real worker cycle (clone sandbox → handle → terminate →
 * flush) on the booted test application, so they share one PostgreSQL session exactly as
 * production requests on a FrankenPHP worker do. After each request a central-domain
 * probe reports what the next, unrelated request would inherit: the database role and
 * tenant setting of the shared session, the tenancy state, the Spatie team and the
 * authenticated user.
 *
 * Requires PostgreSQL. Run with:
 *   php artisan test --compact --configuration=phpunit.pgsql.xml tests/Feature/Research
 */

use App\Enums\SchoolRole;
use App\Listeners\Octane\ResetTenantContext;
use App\Models\School;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Support\Tenancy\RowLevelSecurity;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Octane\ApplicationFactory;
use Laravel\Octane\RequestContext;
use Laravel\Octane\Testing\Fakes\FakeClient;
use Laravel\Octane\Testing\Fakes\FakeWorker;

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Octane tenant-isolation tests require the pgsql connection.');
    }

    $this->seed(PermissionSeeder::class);

    $this->loginRole = DB::selectOne('select session_user as role')->role;

    $this->schoolA = schoolWithDomain('octane-a');
    $this->schoolB = schoolWithDomain('octane-b');

    $this->pupilsA = inSchool($this->schoolA, fn () => AcademicStudent::factory()->count(2)->for(AcademicClass::factory())->create());
    $this->pupilsB = inSchool($this->schoolB, fn () => AcademicStudent::factory()->count(3)->for(AcademicClass::factory())->create());

    $this->adminA = schoolMember($this->schoolA, SchoolRole::SCHOOL_ADMIN);
    $this->teacherB = schoolMember($this->schoolB, SchoolRole::TEACHER);
    $this->tokenA = apiToken($this->adminA);
    $this->tokenB = apiToken($this->teacherB);

    Route::get('__octane-probe', fn () => response()->json([
        'session' => app(RowLevelSecurity::class)->sessionState(),
        'tenancy_initialized' => tenancy()->initialized,
        'permissions_team' => getPermissionsTeamId(),
        'sanctum_user' => auth('sanctum')->id(),
    ]));

    $this->client = new FakeClient([]);
    $this->worker = new FakeWorker(new class(base_path()) extends ApplicationFactory
    {
        /** Serve requests from the already booted test application, warmed like a worker. */
        public function createApplication(array $initialInstances = []): Application
        {
            $app = app();

            foreach ($initialInstances as $key => $value) {
                $app->instance($key, $value);
            }

            return $this->warm($app);
        }
    }, $this->client);

    $this->worker->boot();
});

afterEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        return;
    }

    afterWorkerOperation();

    if (tenancy()->initialized) {
        tenancy()->end();
    }

    app(RowLevelSecurity::class)->leaveTenantContext();
});

/**
 * Octane points the shared database manager at each operation's sandbox and re-points it
 * when the next operation starts, so a real worker never uses it in between. Test code
 * that inspects the database between operations needs it back on the base application.
 */
function afterWorkerOperation(): void
{
    app('db')->setApplication(app());
}

/**
 * Serve one request on the shared worker and return its decoded JSON response.
 *
 * @return array{status: int, json: mixed}
 */
function octaneRequest(FakeWorker $worker, FakeClient $client, string $url, ?string $token = null): array
{
    $server = ['HTTP_ACCEPT' => 'application/json'];

    if ($token !== null) {
        $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
    }

    $request = Request::create($url, 'GET', server: $server);
    $responses = count($client->responses);

    $worker->handle($request, new RequestContext(['request' => $request]));
    afterWorkerOperation();

    expect($client->errors)->toBe([]);

    $response = $client->responses[$responses];

    return ['status' => $response->getStatusCode(), 'json' => json_decode($response->getContent(), true)];
}

/**
 * What an unrelated central-domain request inherits from the worker.
 *
 * @return array<string, mixed>
 */
function octaneProbe(FakeWorker $worker, FakeClient $client): array
{
    return octaneRequest($worker, $client, 'http://'.config('app.domain').'/__octane-probe')['json'];
}

function expectCleanCentralContext(array $probe, string $loginRole): void
{
    expect($probe)->toBe([
        'session' => ['current_user' => $loginRole, 'session_user' => $loginRole, 'tenant' => null],
        'tenancy_initialized' => false,
        'permissions_team' => null,
        'sanctum_user' => null,
    ]);
}

it('serves each school only its own rows when requests alternate on one worker', function () {
    foreach ([[$this->schoolA, $this->tokenA, $this->pupilsA], [$this->schoolB, $this->tokenB, $this->pupilsB], [$this->schoolA, $this->tokenA, $this->pupilsA]] as [$school, $token, $pupils]) {
        $response = octaneRequest($this->worker, $this->client, schoolApi($school, 'pupils'), $token);

        expect($response['status'])->toBe(200)
            ->and(collect($response['json']['data'])->pluck('uuid')->sort()->values()->all())
            ->toBe($pupils->pluck('uuid')->sort()->values()->all());
    }
});

it('returns the shared database session to the central context after every tenant request', function () {
    foreach ([[$this->schoolA, $this->tokenA], [$this->schoolB, $this->tokenB]] as [$school, $token]) {
        expect(octaneRequest($this->worker, $this->client, schoolApi($school, 'pupils'), $token)['status'])->toBe(200);

        expectCleanCentralContext(octaneProbe($this->worker, $this->client), $this->loginRole);
    }
});

it('does not carry the authenticated user, school or roles over to the next request', function () {
    $meA = octaneRequest($this->worker, $this->client, schoolApi($this->schoolA, 'me'), $this->tokenA);
    $anonymous = octaneRequest($this->worker, $this->client, schoolApi($this->schoolA, 'me'));
    $meB = octaneRequest($this->worker, $this->client, schoolApi($this->schoolB, 'me'), $this->tokenB);

    expect($meA['status'])->toBe(200)
        ->and($meA['json']['data'])->toMatchArray(['id' => $this->adminA->id, 'school' => ['id' => $this->schoolA->id, 'name' => $this->schoolA->name], 'roles' => [SchoolRole::SCHOOL_ADMIN->value]])
        ->and($anonymous['status'])->toBe(401)
        ->and($meB['status'])->toBe(200)
        ->and($meB['json']['data'])->toMatchArray(['id' => $this->teacherB->id, 'school' => ['id' => $this->schoolB->id, 'name' => $this->schoolB->name], 'roles' => [SchoolRole::TEACHER->value]]);
});

it('rejects a token of school A replayed against school B on the same worker', function () {
    // Tokens are tenant rows, so school B's session cannot even see school A's token (401).
    expect(octaneRequest($this->worker, $this->client, schoolApi($this->schoolA, 'pupils'), $this->tokenA)['status'])->toBe(200)
        ->and(octaneRequest($this->worker, $this->client, schoolApi($this->schoolB, 'pupils'), $this->tokenA)['status'])->toBe(401)
        ->and(octaneRequest($this->worker, $this->client, schoolApi($this->schoolB, 'pupils'), $this->tokenB)['status'])->toBe(200);
});

it('resets a tenant context left behind by a request whose termination never ran', function () {
    // A worker error after the response skips Octane's termination events entirely.
    $this->worker->onRequestHandled(function (Request $request): void {
        if ($request->getHost() !== config('app.domain')) {
            throw new RuntimeException('Simulated worker failure after responding.');
        }
    });

    $this->worker->handle(
        $request = Request::create(schoolApi($this->schoolA, 'pupils'), 'GET', server: ['HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenA]),
        new RequestContext(['request' => $request]),
    );
    afterWorkerOperation();

    // The response was already sent, and the shared session still carries school A.
    expect($this->client->responses)->toHaveCount(1)
        ->and(app(RowLevelSecurity::class)->sessionState()['tenant'])->toBe((string) $this->schoolA->id);

    expectCleanCentralContext(octaneProbe($this->worker, $this->client), $this->loginRole);
});

it('resets a tenant context left behind by an Octane task', function () {
    $this->worker->handleTask(fn () => tenancy()->initialize($this->schoolB));
    afterWorkerOperation();

    expect(app(RowLevelSecurity::class)->hasTenantContext())->toBeFalse();

    expectCleanCentralContext(octaneProbe($this->worker, $this->client), $this->loginRole);
});

it('leaks the tenant context into the next request without the reset listener (control)', function () {
    app()->instance(ResetTenantContext::class, new class extends ResetTenantContext
    {
        public function handle(object $event): void {}
    });

    expect(octaneRequest($this->worker, $this->client, schoolApi($this->schoolA, 'pupils'), $this->tokenA)['status'])->toBe(200);

    $probe = octaneProbe($this->worker, $this->client);

    expect($probe['session']['current_user'])->toBe(config('tenancy.row_level_security.role'))
        ->and($probe['session']['tenant'])->toBe((string) $this->schoolA->id);
});
