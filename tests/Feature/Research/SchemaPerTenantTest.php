<?php

/**
 * E5 comparator: schema-per-tenant isolation (tenancy.isolation = 'schema').
 *
 * Every school gets its own PostgreSQL schema holding a copy of each RLS-protected table, and
 * the session's search_path selects it. The application code is the same as in the shared-schema
 * (RLS) model; these tests prove the comparator provisions schemas correctly, switches and resets
 * the search_path, and serves the workflows E5 measures (authentication, enrolment, grading)
 * with every row physically stored in the owning school's schema.
 *
 * Requires PostgreSQL. Run with:
 *   php artisan test --compact --configuration=phpunit.pgsql.xml tests/Feature/Research
 */

use App\Enums\SchoolRole;
use App\Models\School;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Support\Tenancy\SchemaPerTenant;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Octane\ApplicationFactory;
use Laravel\Octane\RequestContext;
use Laravel\Octane\Testing\Fakes\FakeClient;
use Laravel\Octane\Testing\Fakes\FakeWorker;

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Schema-per-tenant tests require the pgsql connection.');
    }

    config(['tenancy.isolation' => 'schema', 'tenancy.row_level_security.enabled' => false]);

    $this->seed(PermissionSeeder::class);

    $this->schemas = app(SchemaPerTenant::class);
    $this->schoolA = schoolWithDomain('schema-a');
    $this->schoolB = schoolWithDomain('schema-b');
});

afterEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        return;
    }

    app('db')->setApplication(app());

    if (tenancy()->initialized) {
        tenancy()->end();
    }

    app(SchemaPerTenant::class)->leaveTenantContext();
});

function schemaRows(string $schema, string $table): int
{
    return (int) DB::selectOne(sprintf('select count(*) as total from "%s"."%s"', $schema, $table))->total;
}

/**
 * @return array{class: AcademicClass, pupils: Collection<int, AcademicStudent>}
 */
function schemaSchoolWithPupils(School $school, int $pupils): array
{
    return inSchool($school, function () use ($pupils): array {
        $class = AcademicClass::factory()->create();

        return ['class' => $class, 'pupils' => AcademicStudent::factory()->count($pupils)->for($class)->create()];
    });
}

// ── Provisioning ─────────────────────────────────────────────────────────────

it('gives every school its own schema holding every school-owned table', function () {
    $expected = array_keys($this->schemas->tenantTables());

    foreach ([$this->schoolA, $this->schoolB] as $school) {
        $schema = $this->schemas->schemaName($school->id);

        $tables = collect(DB::select(
            "select table_name from information_schema.tables where table_schema = ? and table_type = 'BASE TABLE' order by table_name",
            [$schema],
        ))->pluck('table_name')->all();

        expect($this->schemas->exists($school->id))->toBeTrue()
            ->and($tables)->toBe($expected);
    }

    // School-owned pivots without a school_id follow the table they reference.
    expect($expected)->toContain('academic_students', 'academic_classes', 'scores', 'subjects', 'departmentables')
        ->not->toContain('users', 'personal_access_tokens', 'roles');
});

it('copies shared catalog rows into new schools and keeps school rows out of public', function () {
    $catalogSubject = Subject::factory()->create(['school_id' => null, 'name' => 'Catalog Subject']);
    $ownSubject = inSchool($this->schoolA, fn () => Subject::factory()->create(['name' => 'School A Subject']));

    $schoolC = School::factory()->create();
    $schemaC = $this->schemas->schemaName($schoolC->id);
    $schemaA = $this->schemas->schemaName($this->schoolA->id);

    expect(DB::table("{$schemaC}.subjects")->where('uuid', $catalogSubject->uuid)->exists())->toBeTrue()
        ->and(DB::table("{$schemaA}.subjects")->where('uuid', $ownSubject->uuid)->exists())->toBeTrue()
        ->and(DB::table("{$schemaC}.subjects")->where('uuid', $ownSubject->uuid)->exists())->toBeFalse()
        ->and(DB::table('public.subjects')->where('uuid', $ownSubject->uuid)->exists())->toBeFalse();
});

it('points foreign keys at the school\'s own tenant tables and at shared public tables', function () {
    $schema = $this->schemas->schemaName($this->schoolA->id);

    $references = collect(DB::select(
        "select ref_ns.nspname as ref_schema, ref.relname as ref_table
           from pg_constraint c
           join pg_class rel on rel.oid = c.conrelid
           join pg_namespace n on n.oid = rel.relnamespace
           join pg_class ref on ref.oid = c.confrelid
           join pg_namespace ref_ns on ref_ns.oid = ref.relnamespace
          where c.contype = 'f' and n.nspname = ? and rel.relname = 'academic_students'",
        [$schema],
    ))->mapWithKeys(fn (object $row) => [$row->ref_table => $row->ref_schema]);

    expect($references->get('academic_classes'))->toBe($schema)
        ->and($references->get('users'))->toBe('public');
});

it('drops a school\'s schema when the school is deleted', function () {
    $this->schoolB->delete();

    expect($this->schemas->exists($this->schoolB->id))->toBeFalse()
        ->and($this->schemas->exists($this->schoolA->id))->toBeTrue();
});

it('drops generated schools\' schemas one statement at a time when the dataset is regenerated', function () {
    Storage::fake('local');

    $options = ['--schools' => 2, '--pupils' => 2, '--teachers' => 1, '--parents' => 1, '--classes' => 1, '--subjects' => 1, '--days' => 1, '--prefix' => 'fr'];

    $this->artisan('research:seed', $options)->assertSuccessful();

    $oldSchoolIds = DB::table('domains')->where('domain', 'like', 'fr-%')->pluck('tenant_id')->all();
    expect($oldSchoolIds)->toHaveCount(2);

    // One transaction holding every school's DROP SCHEMA exhausts PostgreSQL's lock table at
    // realistic scales, so each drop must run outside the transaction that deletes the rows.
    $baseLevel = DB::transactionLevel();
    $dropLevels = [];
    DB::listen(function ($query) use (&$dropLevels) {
        if (str_starts_with($query->sql, 'DROP SCHEMA')) {
            $dropLevels[] = DB::transactionLevel();
        }
    });

    $this->artisan('research:seed', [...$options, '--fresh' => true])->assertSuccessful();

    expect($dropLevels)->toHaveCount(2)
        ->and(array_unique($dropLevels))->toBe([$baseLevel]);

    foreach ($oldSchoolIds as $schoolId) {
        expect($this->schemas->exists($schoolId))->toBeFalse();
    }

    $newSchoolIds = DB::table('domains')->where('domain', 'like', 'fr-%')->pluck('tenant_id')->all();
    expect($newSchoolIds)->toHaveCount(2);

    foreach ($newSchoolIds as $schoolId) {
        expect($this->schemas->exists($schoolId))->toBeTrue();
    }
});

// ── search_path switching ────────────────────────────────────────────────────

it('switches the search_path to the school while tenancy is active and restores it afterwards', function () {
    tenancy()->initialize($this->schoolA);

    expect($this->schemas->currentSearchPath())->toBe($this->schemas->schemaName($this->schoolA->id).', public')
        ->and($this->schemas->hasTenantContext())->toBeTrue();

    tenancy()->end();

    expect($this->schemas->currentSearchPath())->toBe('public')
        ->and($this->schemas->hasTenantContext())->toBeFalse();
});

it('writes tenant rows only into the owning school\'s schema', function () {
    schemaSchoolWithPupils($this->schoolA, 3);

    $schemaA = $this->schemas->schemaName($this->schoolA->id);
    $schemaB = $this->schemas->schemaName($this->schoolB->id);

    expect(schemaRows($schemaA, 'academic_students'))->toBe(3)
        ->and(schemaRows($schemaB, 'academic_students'))->toBe(0)
        ->and(schemaRows('public', 'academic_students'))->toBe(0);
});

// ── Comparator API workflows ─────────────────────────────────────────────────

it('issues, uses and revokes API tokens and rejects them on another school (authentication)', function () {
    $admin = schoolMember($this->schoolA, SchoolRole::SCHOOL_ADMIN);

    $token = $this->postJson(schoolApi($this->schoolA, 'auth/token'), [
        'email' => $admin->email,
        'password' => 'password',
        'device_name' => 'e5-comparator',
    ])->assertCreated()->json('access_token');

    // Tokens and users are shared (public) in both isolation models; the user's school scope
    // keeps a token from authenticating on another school's domain.
    expect(schemaRows('public', 'personal_access_tokens'))->toBe(1);

    $headers = ['Authorization' => 'Bearer '.$token];

    $this->getJson(schoolApi($this->schoolA, 'me'), $headers)
        ->assertOk()
        ->assertJsonPath('data.school.id', $this->schoolA->id);

    app('auth')->forgetGuards();
    $this->getJson(schoolApi($this->schoolB, 'me'), $headers)->assertUnauthorized();

    app('auth')->forgetGuards();
    $this->deleteJson(schoolApi($this->schoolA, 'auth/token'), [], $headers)->assertNoContent();

    expect(schemaRows('public', 'personal_access_tokens'))->toBe(0);
});

it('lists, shows and enrols pupils within the school schema (enrolment)', function () {
    ['class' => $class, 'pupils' => $pupils] = schemaSchoolWithPupils($this->schoolA, 3);
    ['pupils' => $foreignPupils] = schemaSchoolWithPupils($this->schoolB, 2);
    $headers = ['Authorization' => 'Bearer '.apiToken(schoolMember($this->schoolA, SchoolRole::SCHOOL_ADMIN))];

    $this->getJson(schoolApi($this->schoolA, 'classes'), $headers)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $class->uuid);

    $this->getJson(schoolApi($this->schoolA, 'pupils'), $headers)
        ->assertOk()
        ->assertJsonCount(3, 'data');

    $this->getJson(schoolApi($this->schoolA, 'pupils/'.$pupils->first()->uuid), $headers)->assertOk();
    $this->getJson(schoolApi($this->schoolA, 'pupils/'.$foreignPupils->first()->uuid), $headers)->assertNotFound();

    $profile = inSchool($this->schoolA, fn () => StudentProfile::factory()->create());

    $this->postJson(schoolApi($this->schoolA, 'pupils'), ['class' => $class->uuid, 'student_profile' => $profile->uuid], $headers)
        ->assertCreated()
        ->assertJsonPath('data.class.uuid', $class->uuid);

    expect(schemaRows($this->schemas->schemaName($this->schoolA->id), 'academic_students'))->toBe(4)
        ->and(schemaRows($this->schemas->schemaName($this->schoolB->id), 'academic_students'))->toBe(2)
        ->and(schemaRows('public', 'academic_students'))->toBe(0);
});

it('records and reads scores within the school schema (grading)', function () {
    ['class' => $class, 'pupils' => $pupils] = schemaSchoolWithPupils($this->schoolA, 2);

    [$subject, $term, $scoreType] = inSchool($this->schoolA, fn () => [
        Subject::factory()->create(),
        Term::factory()->create(['academic_session_id' => $class->academic_session_id]),
        ScoreType::factory()->for($class)->create(['max_score' => 40]),
    ]);

    $url = schoolApi($this->schoolA, "classes/{$class->uuid}/subjects/{$subject->uuid}/terms/{$term->uuid}/scores");
    $headers = ['Authorization' => 'Bearer '.apiToken(schoolMember($this->schoolA, SchoolRole::TEACHER))];

    $this->putJson($url, ['scores' => $pupils->map(fn (AcademicStudent $pupil) => [
        'pupil_id' => $pupil->id,
        'score_type_id' => $scoreType->id,
        'score' => 30,
    ])->all()], $headers)->assertOk()->assertJsonCount(2, 'data');

    $this->getJson($url, $headers)->assertOk()->assertJsonCount(2, 'data');

    $schemaA = $this->schemas->schemaName($this->schoolA->id);

    expect(schemaRows($schemaA, 'scores'))->toBe(2)
        ->and(schemaRows($schemaA, 'subject_results'))->toBe(2)
        ->and(schemaRows('public', 'scores'))->toBe(0)
        ->and(schemaRows($this->schemas->schemaName($this->schoolB->id), 'scores'))->toBe(0);
});

// ── Long-lived workers ───────────────────────────────────────────────────────

it('does not leave a school schema on the search_path of the next Octane request', function () {
    schemaSchoolWithPupils($this->schoolA, 1);
    $token = apiToken(schoolMember($this->schoolA, SchoolRole::SCHOOL_ADMIN));

    Route::get('__schema-probe', fn () => response()->json([
        'search_path' => app(SchemaPerTenant::class)->currentSearchPath(),
        'tenancy_initialized' => tenancy()->initialized,
    ]));

    $client = new FakeClient([]);
    $worker = new FakeWorker(new class(base_path()) extends ApplicationFactory
    {
        public function createApplication(array $initialInstances = []): Application
        {
            foreach ($initialInstances as $key => $value) {
                app()->instance($key, $value);
            }

            return $this->warm(app());
        }
    }, $client);
    $worker->boot();

    $serve = function (string $url, array $server = []) use ($worker, $client): array {
        $request = Request::create($url, 'GET', server: ['HTTP_ACCEPT' => 'application/json', ...$server]);
        $worker->handle($request, new RequestContext(['request' => $request]));
        app('db')->setApplication(app());

        $response = array_pop($client->responses);

        return ['status' => $response->getStatusCode(), 'json' => json_decode($response->getContent(), true)];
    };

    expect($serve(schoolApi($this->schoolA, 'pupils'), ['HTTP_AUTHORIZATION' => 'Bearer '.$token])['status'])->toBe(200)
        ->and($serve('http://'.config('app.domain').'/__schema-probe')['json'])
        ->toBe(['search_path' => 'public', 'tenancy_initialized' => false])
        ->and($client->errors)->toBe([]);
});

it('keeps generated school schema names free of injection', function () {
    expect($this->schemas->schemaName($this->schoolA->id))->toMatch('/^school_\d+$/')
        ->and(Str::of($this->schemas->schemaName($this->schoolA->id))->startsWith(config('tenancy.schema_per_tenant.prefix')))->toBeTrue();
});
