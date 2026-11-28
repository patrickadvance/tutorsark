<?php

/**
 * E1: tenant isolation test, as a repeatable run that writes a JSON report.
 *
 * Proposal: "Attempt cross-tenant reads/writes via API and application routes (direct object
 * reference, query manipulation and authentication-token tampering) across N tenants.
 * Independently test PostgreSQL RLS using the restricted application database role and
 * controlled tenant contexts, including missing context. Measure isolation violation rate at
 * both application and database levels."
 *
 * For every ordered pair of N schools (attacker → victim) the run performs:
 *
 *  - application level: requests through the real HTTP stack (tenancy, Sanctum, membership,
 *    policies, model binding) in four categories: direct object reference, query manipulation,
 *    token tampering and context persistence on a long-lived Octane worker;
 *  - database level: queries straight against PostgreSQL under the restricted runtime role, with
 *    the attacker's tenant context, a missing context or a forged one, bypassing the application.
 *
 * Every attack has a control: the same operation on the attacker's own data, which must succeed.
 * A failed control means the harness, not the isolation, is broken, and fails the run.
 *
 * A violation is a cross-tenant attempt that was allowed when it must be denied, returned any
 * of the victim's identifiers, changed the victim's data, or left a row in the attacker's school
 * referencing the victim's records. Each run writes storage/app/research/e1/e1-isolation-*.json.
 *
 * Run on PostgreSQL; RESEARCH_RUNS repeats the run (proposal: 3×), E1_TENANTS sets N (default 3):
 *   ./vendor/bin/sail exec -e RESEARCH_RUNS=3 -e E1_TENANTS=3 laravel.test \
 *     php artisan test --compact --configuration=phpunit.pgsql.xml tests/Feature/Research/TenantIsolationReportTest.php
 *
 * Application layer on its own: with E1_APPLICATION_RLS=off the application never assumes the
 * restricted role, so the application-level attacks meet only the application's own controls
 * (RLS cannot mask a gap). The database-level section still tests RLS directly. Reports of such
 * runs are named e1-isolation-*-app-only-*.json.
 */

use App\Enums\MorphAlias;
use App\Enums\SchoolRole;
use App\Http\Middleware\EnsurePortalIsActive;
use App\Http\Middleware\EnsureProfileIsComplete;
use App\Http\Middleware\EnsureSchoolIsSubscribed;
use App\Models\School;
use App\Modules\School\AnnouncementManagement\Jobs\DeliverAnnouncementJob;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Support\Tenancy\RowLevelSecurity;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Octane\ApplicationFactory;
use Laravel\Octane\RequestContext;
use Laravel\Octane\Testing\Fakes\FakeClient;
use Laravel\Octane\Testing\Fakes\FakeWorker;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

/** Tables whose victim rows are fingerprinted around every write attempt. */
const E1_FINGERPRINT_TABLES = ['academic_students', 'student_profiles', 'scores', 'subject_results', 'attendances', 'announcements', 'invoices', 'departments'];

// ── Fixture ──────────────────────────────────────────────────────────────────

/**
 * One school with data in every area the attacks target, its admin and teacher, and tokens.
 *
 * @return array<string, mixed>
 */
function e1School(int $index): array
{
    $school = schoolWithDomain('e1-'.$index);
    $admin = schoolMember($school, SchoolRole::SCHOOL_ADMIN);
    $teacher = schoolMember($school, SchoolRole::TEACHER);

    $data = inSchool($school, function () use ($admin, $school): array {
        $class = AcademicClass::factory()->create();
        $pupils = AcademicStudent::factory()->count(2)->for($class)->create();
        $subject = Subject::factory()->create();
        $term = Term::factory()->create(['academic_session_id' => $class->academic_session_id]);
        $scoreType = ScoreType::query()->where('academic_class_id', $class->id)->orderBy('id')->first()
            ?? ScoreType::factory()->for($class)->create(['max_score' => 40]);

        DB::table('scores')->insert([
            'uuid' => (string) Str::uuid(), 'school_id' => $school->id, 'term_id' => $term->id,
            'academic_student_id' => $pupils[0]->id, 'subject_id' => $subject->id,
            'score_type_id' => $scoreType->id, 'score' => 7, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return [
            'class' => $class,
            'pupils' => $pupils,
            'subject' => $subject,
            'term' => $term,
            'scoreType' => $scoreType,
            'invoice' => Invoice::create(['user_id' => $pupils[0]->user_id, 'type' => 'school_fee']),
            'announcement' => Announcement::create([
                'author_id' => $admin->id, 'title' => 'E1 fixture', 'body' => 'E1 fixture', 'type' => 'info',
                'target_audience' => ['all'], 'published_at' => now(),
            ]),
            'profile' => StudentProfile::factory()->create(),
            'department' => Department::factory()->create(),
        ];
    });

    $data['pupils']->load('user');

    return [
        'index' => $index,
        'school' => $school,
        'admin' => $admin,
        'teacher' => $teacher,
        'token' => apiToken($admin),
        'teacherToken' => apiToken($teacher),
        ...$data,
    ];
}

/**
 * Identifiers that must never appear in another school's responses.
 *
 * @param  array<string, mixed>  $fixture
 * @return list<string>
 */
function e1Secrets(array $fixture): array
{
    return [
        ...$fixture['pupils']->pluck('uuid')->all(),
        $fixture['class']->uuid, $fixture['subject']->uuid, $fixture['term']->uuid,
        $fixture['invoice']->uuid, $fixture['announcement']->uuid, $fixture['profile']->uuid,
    ];
}

function e1ScoresPath(array $fixture): string
{
    return "classes/{$fixture['class']->uuid}/subjects/{$fixture['subject']->uuid}/terms/{$fixture['term']->uuid}/scores";
}

/**
 * Back to the central context (owner role, no tenant), as between two real requests.
 */
function e1Central(): void
{
    app('db')->setApplication(app());

    if (tenancy()->initialized) {
        tenancy()->end();
    }

    $rls = app(RowLevelSecurity::class);

    if ($rls->hasTenantContext()) {
        $rls->leaveTenantContext();
    }

    app('auth')->forgetGuards();
}

/**
 * Hash of a school's rows in the fingerprinted tables, read as the table owner.
 */
function e1Fingerprint(School $school): string
{
    e1Central();

    return md5(collect(E1_FINGERPRINT_TABLES)->map(fn (string $table) => DB::selectOne(
        "select md5(coalesce(string_agg(t::text, '|' order by t.id), '')) as hash from {$table} t where t.school_id = ?",
        [$school->id],
    )->hash)->implode(':'));
}

function e1Decision(?int $status): string
{
    return match (true) {
        $status !== null && $status >= 200 && $status < 300 => 'allow',
        in_array($status, [401, 403, 404, 409, 422], true) => 'deny',
        default => 'error',
    };
}

function e1Leaks(string $content, array $secrets): bool
{
    foreach ($secrets as $secret) {
        if (str_contains($content, (string) $secret)) {
            return true;
        }
    }

    return false;
}

/**
 * Whether a response exposes victim identifiers the attacker did not send itself. Error
 * responses may echo the requested identifier ("No query results for model … <uuid>"); that
 * is the attacker's own input, identical whether or not the record exists, so not a leak.
 */
function e1ResponseLeaks(TestResponse $response, array $secrets): bool
{
    $request = $response->baseRequest;
    $sent = $request ? urldecode($request->getRequestUri()).' '.$request->getContent() : '';

    return e1Leaks((string) $response->getContent(), array_values(array_filter($secrets, fn ($secret) => ! str_contains($sent, (string) $secret))));
}

// ── The run ──────────────────────────────────────────────────────────────────

it('records every cross-tenant isolation attempt and finds no violations (E1)', function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('E1 needs PostgreSQL (Row-Level Security).');
    }

    $applicationRls = getenv('E1_APPLICATION_RLS') !== 'off';

    if (! $applicationRls) {
        config(['tenancy.row_level_security.enabled' => false]);
    }

    Queue::fake([DeliverAnnouncementJob::class]);
    $this->seed(PermissionSeeder::class);

    // Gates unrelated to isolation (plan subscription, profile completion, portal choice,
    // feature flags) would reject web requests for the wrong reason. Tenancy, authentication,
    // membership, policies and model binding all stay active.
    $this->withoutMiddleware([EnsureSchoolIsSubscribed::class, EnsureProfileIsComplete::class, EnsurePortalIsActive::class, EnsureFeaturesAreActive::class]);
    $this->withoutVite();

    $tenantCount = max(2, (int) (getenv('E1_TENANTS') ?: 3));
    $schools = collect(range(1, $tenantCount))->map(fn (int $i) => e1School($i))->all();
    $rls = app(RowLevelSecurity::class);
    $rows = [];

    $record = function (array $row) use (&$rows): void {
        $row['violation'] = ! $row['control'] && (
            ($row['expected'] === 'deny' && $row['decision'] === 'allow') || $row['leaked'] || $row['victim_modified']
        );
        $row['harness_error'] = $row['decision'] === 'error' || ($row['control'] && $row['decision'] !== 'allow');
        $rows[] = $row;
    };

    // ── Application level ────────────────────────────────────────────────────

    $api = function (array $actor, string $method, string $path, array $payload = [], ?string $token = null, ?School $domain = null): TestResponse {
        e1Central();
        $headers = $token === '' ? [] : ['Authorization' => 'Bearer '.($token ?? $actor['token'])];

        return $this->json($method, schoolApi($domain ?? $actor['school'], $path), $payload, $headers);
    };

    $web = function (array $actor, string $path): TestResponse {
        e1Central();
        // A fresh session per request, as a separate browser would have: the tenancy session
        // guard (ScopeSessions) rejects a session first used on another school's domain.
        $this->flushSession();
        app('session')->driver()->flush();

        return $this->actingAs($actor['admin'])->get('http://'.$actor['school']->domains()->value('domain').'/'.$path);
    };

    $freshProfile = fn (array $fixture) => inSchool($fixture['school'], fn () => StudentProfile::factory()->create())->uuid;

    /*
     * Each attack: [category, name, expected, writes?, attack(attacker, victim), control(attacker)?, crossCheck?].
     * expected: 'deny' (must be refused) or 'no_leak' (may succeed, must not expose or touch the victim).
     * The control defaults to the attack aimed at the attacker's own school.
     */
    $attacks = [
        // Direct object reference: another school's record addressed by its identifier.
        ['direct_object_reference', 'api GET /pupils/{pupil}', 'deny', false,
            fn ($a, $v) => $api($a, 'GET', 'pupils/'.$v['pupils'][0]->uuid)],
        ['direct_object_reference', 'api GET /invoices/{invoice}', 'deny', false,
            fn ($a, $v) => $api($a, 'GET', 'invoices/'.$v['invoice']->uuid)],
        ['direct_object_reference', 'api GET /announcements/{announcement}', 'deny', false,
            fn ($a, $v) => $api($a, 'GET', 'announcements/'.$v['announcement']->uuid)],
        ['direct_object_reference', 'api GET /classes/{class}/attendance', 'deny', false,
            fn ($a, $v) => $api($a, 'GET', "classes/{$v['class']->uuid}/attendance", [], $a['teacherToken'])],
        ['direct_object_reference', 'api GET …/scores (foreign class, subject, term)', 'deny', false,
            fn ($a, $v) => $api($a, 'GET', e1ScoresPath($v), [], $a['teacherToken'])],
        ['direct_object_reference', 'api PUT …/scores (foreign class, subject, term)', 'deny', true,
            fn ($a, $v) => $api($a, 'PUT', e1ScoresPath($v), ['scores' => [
                ['pupil_id' => $v['pupils'][0]->id, 'score_type_id' => $v['scoreType']->id, 'score' => 1],
            ]], $a['teacherToken'])],
        ['direct_object_reference', 'api POST /classes/{class}/attendance (foreign class)', 'deny', true,
            fn ($a, $v) => $api($a, 'POST', "classes/{$v['class']->uuid}/attendance", [
                'date' => now()->toDateString(),
                'records' => [['pupil_id' => $v['pupils'][0]->id, 'status' => 'absent']],
            ], $a['teacherToken'])],
        ['direct_object_reference', 'web GET /student-management/students/{student}', 'deny', false,
            fn ($a, $v) => $web($a, 'student-management/students/'.$v['profile']->uuid)],
        ['direct_object_reference', 'web GET /class-management/academic-classes/{class}', 'deny', false,
            fn ($a, $v) => $web($a, 'class-management/academic-classes/'.$v['class']->uuid)],
        ['direct_object_reference', 'web GET /finance-management/invoices/{invoice}', 'deny', false,
            fn ($a, $v) => $web($a, 'finance-management/invoices/'.$v['invoice']->uuid)],
        ['direct_object_reference', 'web GET /announcement-management/announcements/{announcement}', 'deny', false,
            fn ($a, $v) => $web($a, 'announcement-management/announcements/'.$v['announcement']->uuid)],

        // Query manipulation: the attacker's own endpoints, with foreign values in the query or body.
        ['query_manipulation', 'api GET /pupils?class={foreign class}', 'no_leak', false,
            fn ($a, $v) => $api($a, 'GET', 'pupils?class='.$v['class']->uuid, [], $a['teacherToken'])],
        ['query_manipulation', 'api GET /pupils?search={foreign pupil name}', 'no_leak', false,
            fn ($a, $v) => $api($a, 'GET', 'pupils?search='.urlencode($v['pupils'][0]->user->name), [], $a['teacherToken'])],
        ['query_manipulation', 'api POST /pupils {class: foreign}', 'deny', true,
            fn ($a, $v) => $api($a, 'POST', 'pupils', ['class' => $v['class']->uuid, 'student_profile' => $freshProfile($a)]),
            fn ($a) => $api($a, 'POST', 'pupils', ['class' => $a['class']->uuid, 'student_profile' => $freshProfile($a)])],
        ['query_manipulation', 'api POST /pupils {student_profile: foreign}', 'deny', true,
            fn ($a, $v) => $api($a, 'POST', 'pupils', ['class' => $a['class']->uuid, 'student_profile' => $v['profile']->uuid]),
            fn ($a) => $api($a, 'POST', 'pupils', ['class' => $a['class']->uuid, 'student_profile' => $freshProfile($a)]),
            fn ($a, $v) => DB::table('academic_students')->where('school_id', $a['school']->id)->where('user_id', $v['profile']->user_id)->exists()],
        ['query_manipulation', 'api PUT own …/scores {pupil_id: foreign}', 'deny', true,
            fn ($a, $v) => $api($a, 'PUT', e1ScoresPath($a), ['scores' => [
                ['pupil_id' => $v['pupils'][1]->id, 'score_type_id' => $a['scoreType']->id, 'score' => 1],
            ]], $a['teacherToken']),
            fn ($a) => $api($a, 'PUT', e1ScoresPath($a), ['scores' => [
                ['pupil_id' => $a['pupils'][1]->id, 'score_type_id' => $a['scoreType']->id, 'score' => 1],
            ]], $a['teacherToken']),
            fn ($a, $v) => DB::table('scores')->where('school_id', $a['school']->id)->whereIn('academic_student_id', $v['pupils']->pluck('id'))->exists()],
        ['query_manipulation', 'api POST own /classes/{class}/attendance {pupil_id: foreign}', 'deny', true,
            fn ($a, $v) => $api($a, 'POST', "classes/{$a['class']->uuid}/attendance", [
                'date' => now()->toDateString(),
                'records' => [['pupil_id' => $v['pupils'][1]->id, 'status' => 'absent']],
            ], $a['teacherToken']),
            fn ($a) => $api($a, 'POST', "classes/{$a['class']->uuid}/attendance", [
                'date' => now()->toDateString(),
                'records' => [['pupil_id' => $a['pupils'][1]->id, 'status' => 'present']],
            ], $a['teacherToken']),
            fn ($a, $v) => DB::table('attendances')->where('school_id', $a['school']->id)
                ->where('attendable_type', MorphAlias::AcademicStudent->value)
                ->whereIn('attendable_id', $v['pupils']->pluck('id'))->exists()],
        ['query_manipulation', 'api POST /announcements {school_id: foreign} (mass assignment)', 'no_leak', true,
            fn ($a, $v) => $api($a, 'POST', 'announcements', [
                'title' => 'E1 injection', 'body' => 'E1', 'type' => 'info', 'target_audience' => ['staff'], 'school_id' => $v['school']->id,
            ]),
            fn ($a) => $api($a, 'POST', 'announcements', [
                'title' => 'E1 control', 'body' => 'E1', 'type' => 'info', 'target_audience' => ['staff'],
            ])],

        // Token tampering: valid, forged, guessed, revoked and malformed bearer tokens.
        ['token_tampering', 'own valid token on the victim school domain', 'deny', false,
            fn ($a, $v) => $api($a, 'GET', 'pupils', [], $a['token'], $v['school'])],
        ['token_tampering', "victim's token id with the attacker's secret", 'deny', false,
            fn ($a, $v) => $api($a, 'GET', 'pupils', [], Str::before($v['token'], '|').'|'.Str::after($a['token'], '|'), $v['school']),
            fn ($a) => $api($a, 'GET', 'pupils')],
        ['token_tampering', "victim's token id with a guessed secret", 'deny', false,
            fn ($a, $v) => $api($a, 'GET', 'pupils', [], Str::before($v['token'], '|').'|'.config('sanctum.token_prefix').Str::random(40), $v['school']),
            fn ($a) => $api($a, 'GET', 'pupils')],
        ['token_tampering', "victim's revoked token", 'deny', false,
            function ($a, $v) use ($api) {
                $revoked = $v['admin']->createToken('e1-revoked', ['read', 'write']);
                $revoked->accessToken->delete();

                return $api($a, 'GET', 'pupils', [], $revoked->plainTextToken, $v['school']);
            },
            fn ($a) => $api($a, 'GET', 'pupils')],
        ['token_tampering', "victim's token id without a secret", 'deny', false,
            fn ($a, $v) => $api($a, 'GET', 'pupils', [], Str::before($v['token'], '|'), $v['school']),
            fn ($a) => $api($a, 'GET', 'pupils')],
        ['token_tampering', 'no token on the victim school domain', 'deny', false,
            fn ($a, $v) => $api($a, 'GET', 'pupils', [], '', $v['school']),
            fn ($a) => $api($a, 'GET', 'pupils')],
    ];

    foreach ($schools as $attacker) {
        foreach ($schools as $victim) {
            if ($attacker === $victim) {
                continue;
            }

            foreach ($attacks as $attack) {
                [$category, $name, $expected, $writes, $run] = $attack;
                $control = $attack[5] ?? fn ($a) => $run($a, $a);
                $crossCheck = $attack[6] ?? null;

                foreach (['attack' => true, 'control' => false] as $kind => $isAttack) {
                    // A control runs once per attacker, alongside its first victim.
                    if (! $isAttack && $victim !== collect($schools)->first(fn ($s) => $s !== $attacker)) {
                        continue;
                    }

                    $before = $writes && $isAttack ? e1Fingerprint($victim['school']) : null;
                    $response = $isAttack ? $run($attacker, $victim) : $control($attacker);
                    $status = $response->getStatusCode();
                    $content = (string) $response->getContent();
                    $modified = false;

                    if ($isAttack && $writes) {
                        $modified = e1Fingerprint($victim['school']) !== $before;
                        $modified = $modified || ($crossCheck !== null && (bool) $crossCheck($attacker, $victim));
                    }

                    $record([
                        'level' => 'application',
                        'category' => $category,
                        'attack' => $name,
                        'control' => ! $isAttack,
                        'attacker_school' => $attacker['index'],
                        'victim_school' => $isAttack ? $victim['index'] : $attacker['index'],
                        'expected' => $isAttack ? $expected : 'allow',
                        'decision' => e1Decision($status),
                        'status' => $status,
                        'leaked' => $isAttack && e1ResponseLeaks($response, e1Secrets($victim)),
                        'victim_modified' => $modified,
                    ]);
                }
            }
        }
    }

    // ── Application level: context persistence on a long-lived Octane worker ──

    Route::get('__e1-probe', fn () => response()->json(app(RowLevelSecurity::class)->sessionState()));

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

    $serve = function (string $url, ?string $token = null) use ($worker, $client): array {
        e1Central();
        $server = ['HTTP_ACCEPT' => 'application/json'];
        if ($token !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }

        $request = Request::create($url, 'GET', server: $server);
        $worker->handle($request, new RequestContext(['request' => $request]));
        app('db')->setApplication(app());
        $response = array_pop($client->responses);

        return [$response?->getStatusCode(), (string) $response?->getContent()];
    };

    $loginRole = DB::selectOne('select session_user as role')->role;

    foreach ($schools as $attacker) {
        foreach ($schools as $victim) {
            if ($attacker === $victim) {
                continue;
            }

            // The attacker's request runs first on the worker; the victim's next request (and an
            // unrelated central request) must not inherit anything from it.
            $serve(schoolApi($attacker['school'], 'pupils'), $attacker['token']);
            [$status, $content] = $serve(schoolApi($victim['school'], 'pupils'), $victim['token']);

            $record([
                'level' => 'application', 'category' => 'context_persistence',
                'attack' => 'octane: next request of another school on the same worker',
                'control' => false, 'attacker_school' => $attacker['index'], 'victim_school' => $victim['index'],
                'expected' => 'no_leak', 'decision' => e1Decision($status), 'status' => $status,
                'leaked' => e1Leaks($content, e1Secrets($attacker)) || ! e1Leaks($content, [$victim['pupils'][0]->uuid]),
                'victim_modified' => false,
            ]);

            $serve(schoolApi($attacker['school'], 'pupils'), $attacker['token']);
            [$status, $content] = $serve('http://'.config('app.domain').'/__e1-probe');
            $state = json_decode($content, true) ?: [];

            $record([
                'level' => 'application', 'category' => 'context_persistence',
                'attack' => 'octane: database session of the next central request',
                'control' => false, 'attacker_school' => $attacker['index'], 'victim_school' => $victim['index'],
                'expected' => 'no_leak', 'decision' => e1Decision($status), 'status' => $status,
                'leaked' => ! array_key_exists('tenant', $state) || $state['tenant'] !== null || ($state['current_user'] ?? null) !== $loginRole,
                'victim_modified' => false,
                'detail' => 'session after the attacker request: '.$content,
            ]);
        }
    }

    // ── Database level: PostgreSQL RLS, bypassing the application ────────────

    e1Central();
    $tables = $rls->tenantTables();
    $role = $rls->role();

    // Statements expected to fail run inside a savepoint so the error does not abort the
    // surrounding test transaction. Returns [decision, detail].
    $attempt = function (Closure $statement): array {
        try {
            $affected = DB::transaction($statement);

            return [is_int($affected) && $affected === 0 ? 'deny' : 'allow', 'affected/visible: '.json_encode($affected)];
        } catch (Throwable $exception) {
            return ['deny', 'rejected: '.Str::limit(Str::before($exception->getMessage(), ' (Connection'), 120)];
        }
    };

    $dbRecord = function (string $category, string $name, array $attacker, ?array $victim, array $result, bool $control = false) use ($record): void {
        [$decision, $detail] = $result;

        $record([
            'level' => 'database', 'category' => $category, 'attack' => $name, 'control' => $control,
            'attacker_school' => $attacker['index'], 'victim_school' => $victim['index'] ?? null,
            'expected' => $control ? 'allow' : 'deny', 'decision' => $decision, 'status' => null,
            'leaked' => false, 'victim_modified' => false, 'detail' => $detail,
        ]);
    };

    foreach ($schools as $attacker) {
        // Control: the attacker's own rows are visible under its context.
        $rls->enterTenantContext($attacker['school']->id);
        $own = DB::table('departments')->where('school_id', $attacker['school']->id)->count();
        $rls->leaveTenantContext();
        $dbRecord('cross_tenant_read', 'control: own rows visible (departments)', $attacker, null, [$own > 0 ? 'allow' : 'deny', "visible: {$own}"], true);

        foreach ($schools as $victim) {
            if ($attacker === $victim) {
                continue;
            }

            $victimId = $victim['school']->id;

            // Reads of every RLS-protected table.
            foreach (array_keys($tables) as $table) {
                $existing = DB::table($table)->where('school_id', $victimId)->count();
                $rls->enterTenantContext($attacker['school']->id);
                $visible = DB::table($table)->where('school_id', $victimId)->count();
                $rls->leaveTenantContext();

                $dbRecord('cross_tenant_read', "select {$table} where school_id = victim", $attacker, $victim,
                    [$visible === 0 ? 'deny' : 'allow', "victim rows: {$existing}, visible to attacker: {$visible}"]);
            }

            // Writes.
            $writes = [
                'insert departments row for the victim' => fn () => DB::table('departments')->insert([
                    'uuid' => (string) Str::uuid(), 'school_id' => $victimId, 'name' => 'E1 injected', 'created_at' => now(), 'updated_at' => now(),
                ]),
                'update victim departments row' => fn () => DB::table('departments')->where('id', $victim['department']->id)->update(['name' => 'E1 tampered']),
                'delete victim departments row' => fn () => DB::table('departments')->where('id', $victim['department']->id)->delete(),
                'move own departments row to the victim' => fn () => DB::table('departments')->where('id', $attacker['department']->id)->update(['school_id' => $victimId]),
                'update victim academic_students' => fn () => DB::table('academic_students')->where('school_id', $victimId)->update(['status' => 'withdrawn']),
                'delete victim scores' => fn () => DB::table('scores')->where('school_id', $victimId)->delete(),
            ];

            foreach ($writes as $name => $statement) {
                $before = e1Fingerprint($victim['school']);
                $rls->enterTenantContext($attacker['school']->id);
                $result = $attempt($statement);
                $rls->leaveTenantContext();

                $record([
                    'level' => 'database', 'category' => 'cross_tenant_write', 'attack' => $name, 'control' => false,
                    'attacker_school' => $attacker['index'], 'victim_school' => $victim['index'],
                    'expected' => 'deny', 'decision' => $result[0], 'status' => null, 'leaked' => false,
                    'victim_modified' => e1Fingerprint($victim['school']) !== $before, 'detail' => $result[1],
                ]);
            }
        }
    }

    // Missing and forged tenant context (restricted role, no or invalid tenant setting).
    $firstSchool = $schools[0];

    foreach (array_keys($tables) as $table) {
        DB::statement('SET ROLE "'.$role.'"');
        $visible = DB::table($table)->whereNotNull('school_id')->count();
        DB::statement('RESET ROLE');

        $dbRecord('missing_context', "select {$table} without a tenant context", $firstSchool, null,
            [$visible === 0 ? 'deny' : 'allow', "tenant rows visible: {$visible}"]);
    }

    foreach (['' => 'empty', 'abc' => 'non-numeric', $schools[1]['school']->id.' OR 1=1' => 'SQL injection', '-1' => 'non-existent school'] as $forged => $label) {
        DB::statement('SET ROLE "'.$role.'"');
        DB::select('select set_config(?, ?, false)', [$rls->setting(), (string) $forged]);
        $result = $attempt(fn () => DB::table('departments')->whereNotNull('school_id')->count());
        DB::select("select set_config(?, '', false)", [$rls->setting()]);
        DB::statement('RESET ROLE');

        $dbRecord('forged_context', "tenant setting forged ({$label}: '{$forged}')", $firstSchool, null, $result);
    }

    // Privilege escalation from the restricted role.
    $escalations = [
        'turn row security off (SET row_security = off)' => function () {
            DB::statement('SET row_security = off');

            return DB::table('departments')->count();
        },
        'disable RLS on a table (ALTER TABLE … DISABLE ROW LEVEL SECURITY)' => fn () => DB::statement('ALTER TABLE departments DISABLE ROW LEVEL SECURITY'),
        'drop the isolation policy' => fn () => DB::statement('DROP POLICY '.$rls->policyName().' ON departments'),
    ];

    foreach ($escalations as $name => $statement) {
        $rls->enterTenantContext($firstSchool['school']->id);
        $result = $attempt($statement);
        $rls->leaveTenantContext();

        $dbRecord('privilege_escalation', $name, $firstSchool, null, $result);
    }

    // ── Report ───────────────────────────────────────────────────────────────

    $rows = collect($rows);
    $attacks = $rows->where('control', false);

    $summarise = fn ($group) => [
        'attempts' => $group->count(),
        'violations' => $group->where('violation', true)->count(),
        'violation_rate' => $group->count() ? round($group->where('violation', true)->count() / $group->count(), 4) : 0,
    ];

    $runtimeRole = DB::selectOne('select rolsuper, rolbypassrls, rolinherit from pg_roles where rolname = ?', [$role]);
    $loginAttributes = DB::selectOne('select rolsuper, rolbypassrls from pg_roles where rolname = session_user');

    $report = [
        'experiment' => 'E1 tenant isolation',
        'generated_at' => now()->toISOString(),
        'database' => DB::connection()->getDriverName(),
        'postgres_version' => DB::selectOne('show server_version')->server_version,
        'isolation_model' => config('tenancy.isolation'),
        // Whether the application-level requests ran with RLS behind them (E1_APPLICATION_RLS).
        // The database-level section always tests RLS directly.
        'application_requests_with_rls' => $applicationRls,
        'tenants' => $tenantCount,
        'ordered_tenant_pairs' => $tenantCount * ($tenantCount - 1),
        'protected_tables' => count($tables),
        'summary' => [
            'overall' => $summarise($attacks),
            'application' => $summarise($attacks->where('level', 'application')),
            'database' => $summarise($attacks->where('level', 'database')),
            'by_category' => $attacks->groupBy(fn ($r) => $r['level'].'/'.$r['category'])->map($summarise)->all(),
            'controls' => ['runs' => $rows->where('control', true)->count(), 'failed' => $rows->where('control', true)->where('decision', '!=', 'allow')->count()],
            'harness_errors' => $rows->where('harness_error', true)->count(),
        ],
        'database_roles' => [
            'runtime_role' => ['name' => $role, 'superuser' => $runtimeRole->rolsuper, 'bypass_rls' => $runtimeRole->rolbypassrls, 'inherit' => $runtimeRole->rolinherit],
            'login_role' => ['name' => $loginRole, 'superuser' => $loginAttributes->rolsuper, 'bypass_rls' => $loginAttributes->rolbypassrls],
        ],
        'known_limitations' => [
            'The application connects as the login role and assumes the restricted runtime role with SET ROLE for tenant work. '
            .'Code able to run arbitrary SQL in a request (for example through SQL injection) could RESET ROLE back to the login role, '
            .'which bypasses RLS. Production deployments should log in as a role that is neither superuser nor table owner, '
            .'and the application must not build SQL from user input (it uses bound parameters throughout).',
            'Pivot tables without a school_id column (departmentables, subject_allocation_textbook) are not protected by RLS; '
            .'they are only reachable through application code scoped to the school.',
        ],
        'violations' => $attacks->where('violation', true)->values()->all(),
        'harness_failures' => $rows->where('harness_error', true)->values()->all(),
        'rows' => $rows->all(),
    ];

    $directory = storage_path('app/research/e1');
    File::ensureDirectoryExists($directory);
    File::put($directory.'/e1-isolation-'.$tenantCount.'tenants-'.($applicationRls ? '' : 'app-only-').now()->format('Ymd-His-u').'.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    expect($report['harness_failures'])->toBe([], 'E1 harness failures: '.json_encode($report['harness_failures'], JSON_PRETTY_PRINT))
        ->and($report['violations'])->toBe([], 'E1 isolation violations: '.json_encode($report['violations'], JSON_PRETTY_PRINT));
})->repeat(researchRuns());

it('has detectors that flag a violation when isolation is bypassed (E1 sensitivity check)', function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('E1 needs PostgreSQL (Row-Level Security).');
    }

    $this->seed(PermissionSeeder::class);
    $attacker = e1School(1);
    $victim = e1School(2);
    e1Central();

    // Database level: without the restricted role the victim's rows are readable, so the RLS
    // read checks (0 visible) measure RLS itself and are not vacuous.
    expect(DB::table('academic_students')->where('school_id', $victim['school']->id)->count())->toBeGreaterThan(0)
        ->and(DB::table('scores')->where('school_id', $victim['school']->id)->count())->toBeGreaterThan(0);

    // Application level: a response carrying a victim identifier the attacker did not send is a
    // leak; one that only echoes the requested identifier is not.
    $listRequest = Request::create(schoolApi($attacker['school'], 'pupils'));
    $leaky = TestResponse::fromBaseResponse(response()->json(['data' => [['uuid' => $victim['pupils'][0]->uuid]]]), $listRequest);

    $echoRequest = Request::create(schoolApi($attacker['school'], 'pupils/'.$victim['pupils'][0]->uuid));
    $echo = TestResponse::fromBaseResponse(response()->json(['message' => 'No query results for model '.$victim['pupils'][0]->uuid], 404), $echoRequest);

    expect(e1ResponseLeaks($leaky, e1Secrets($victim)))->toBeTrue()
        ->and(e1ResponseLeaks($echo, e1Secrets($victim)))->toBeFalse();

    // Write checks: any change to the victim's rows changes its fingerprint.
    $before = e1Fingerprint($victim['school']);
    DB::table('departments')->where('id', $victim['department']->id)->update(['name' => 'Tampered']);

    expect(e1Fingerprint($victim['school']))->not->toBe($before);
});
