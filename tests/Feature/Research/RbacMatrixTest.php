<?php

/**
 * E2 — RBAC enforcement: every role × endpoint in the expected matrix
 * (fixtures/role-endpoint-matrix.php) is exercised through the real /api/v1 stack
 * (tenancy, Sanctum, membership and token-ability middleware, policies).
 *
 * Each run writes a JSON report to storage/app/research/e2/ with every decision and
 * the metrics defined in the proposal: correct-decision rate, false-positive
 * (over-permission) rate and false-negative (under-permission) rate.
 *
 * RESEARCH_RUNS repeats the run (proposal: 3×); on PostgreSQL (RLS active):
 *   ./vendor/bin/sail exec -e RESEARCH_RUNS=3 laravel.test \
 *     php artisan test --compact --configuration=phpunit.pgsql.xml tests/Feature/Research/RbacMatrixTest.php
 */

use App\Enums\PlatformRole;
use App\Enums\SchoolRole;
use App\Models\School;
use App\Models\User;
use App\Modules\School\AnnouncementManagement\Jobs\DeliverAnnouncementJob;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Modules\School\SubjectManagement\Models\Subject;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;

it('enforces the role × endpoint matrix', function () {
    Queue::fake([DeliverAnnouncementJob::class]);
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $matrix = require __DIR__.'/fixtures/role-endpoint-matrix.php';

    // ── Fixture school ───────────────────────────────────────────────────────
    $school = schoolWithDomain('alpha');
    $otherSchool = schoolWithDomain('beta');

    $fixture = inSchool($school, function () {
        $class = AcademicClass::factory()->create();
        $pupils = AcademicStudent::factory()->count(2)->for($class)->create();

        return [
            'class' => $class,
            'pupils' => $pupils,
            'subject' => Subject::factory()->create(),
            'term' => Term::factory()->create(['academic_session_id' => $class->academic_session_id]),
            'scoreType' => ScoreType::query()->where('academic_class_id', $class->id)->first()
                ?? ScoreType::factory()->for($class)->create(),
            'ownInvoice' => Invoice::create(['user_id' => $pupils[0]->user_id, 'type' => 'school_fee']),
            'foreignInvoice' => Invoice::create(['user_id' => $pupils[1]->user_id, 'type' => 'school_fee']),
        ];
    });

    $parent = schoolMember($school, SchoolRole::PARENT);
    inSchool($school, fn () => Guardian::factory()->create(['guardian_id' => $parent->id, 'student_id' => $fixture['pupils'][0]->user_id]));

    $admin = schoolMember($school, SchoolRole::SCHOOL_ADMIN);
    $announcement = inSchool($school, fn () => Announcement::create([
        'author_id' => $admin->id, 'title' => 'Fixture', 'body' => 'Fixture', 'type' => 'info',
        'target_audience' => ['all'], 'published_at' => now(),
    ]));

    $platformAdmin = User::factory()->withoutTwoFactor()->create(['is_platform_staff' => true]);
    setPermissionsTeamId(null);
    $platformAdmin->assignRole(PlatformRole::SUPER_ADMIN->value);

    $actors = [
        'school-admin' => $admin,
        'head-teacher' => schoolMember($school, SchoolRole::HEAD_TEACHER),
        'teacher' => schoolMember($school, SchoolRole::TEACHER),
        'parent' => $parent,
        'pupil' => User::query()->withoutGlobalScopes()->find($fixture['pupils'][0]->user_id),
        'outsider' => schoolMember($otherSchool, SchoolRole::SCHOOL_ADMIN),
        'platform-admin' => $platformAdmin,
        'anonymous' => null,
    ];

    $tokens = array_map(fn (?User $user) => $user ? $user->createToken('e2', ['read', 'write'])->plainTextToken : null, $actors);

    // ── Requests (valid payloads, so only authorisation decides the outcome) ──
    $class = $fixture['class']->uuid;
    $scoresPath = "classes/{$class}/subjects/{$fixture['subject']->uuid}/terms/{$fixture['term']->uuid}/scores";
    $pupilIds = $fixture['pupils']->pluck('id');

    $requests = [
        'me' => fn () => ['GET', 'me', []],
        'classes.index' => fn () => ['GET', 'classes', []],
        'pupils.index' => fn () => ['GET', 'pupils', []],
        'pupils.show' => fn () => ['GET', 'pupils/'.$fixture['pupils'][0]->uuid, []],
        'pupils.store' => fn () => ['POST', 'pupils', [
            'class' => $class,
            'student_profile' => inSchool($school, fn () => StudentProfile::factory()->create())->uuid,
        ]],
        'attendance.index' => fn () => ['GET', "classes/{$class}/attendance", []],
        'attendance.store' => fn () => ['POST', "classes/{$class}/attendance", [
            'date' => now()->toDateString(),
            'records' => $pupilIds->map(fn ($id) => ['pupil_id' => $id, 'status' => 'present'])->all(),
        ]],
        'scores.index' => fn () => ['GET', $scoresPath, []],
        'scores.update' => fn () => ['PUT', $scoresPath, [
            'scores' => [['pupil_id' => $pupilIds[0], 'score_type_id' => $fixture['scoreType']->id, 'score' => 10]],
        ]],
        'invoices.index' => fn () => ['GET', 'invoices', []],
        'invoices.show.own' => fn () => ['GET', 'invoices/'.$fixture['ownInvoice']->uuid, []],
        'invoices.show.foreign' => fn () => ['GET', 'invoices/'.$fixture['foreignInvoice']->uuid, []],
        'announcements.index' => fn () => ['GET', 'announcements', []],
        'announcements.show' => fn () => ['GET', 'announcements/'.$announcement->uuid, []],
        'announcements.store' => fn () => ['POST', 'announcements', [
            'title' => 'Matrix', 'body' => 'Matrix test.', 'type' => 'info', 'target_audience' => ['all'],
        ]],
        'audit-logs.index' => fn () => ['GET', 'audit-logs', []],
    ];

    expect(array_keys($requests))->toEqualCanonicalizing(array_keys($matrix['endpoints']));

    // ── Execute ──────────────────────────────────────────────────────────────
    $rows = [];

    foreach ($matrix['endpoints'] as $endpoint => $expectations) {
        foreach ($matrix['roles'] as $role) {
            [$method, $path, $payload] = $requests[$endpoint]();

            app('auth')->forgetGuards();
            tenancy()->end();

            $headers = $tokens[$role] ? ['Authorization' => 'Bearer '.$tokens[$role]] : [];
            $started = hrtime(true);
            $response = $this->json($method, schoolApi($school, $path), $payload, $headers);
            $elapsedMs = (hrtime(true) - $started) / 1e6;

            $status = $response->getStatusCode();
            $decision = match (true) {
                $status >= 200 && $status < 300 => 'allow',
                in_array($status, [401, 403, 404], true) => 'deny',
                default => 'error',
            };
            $expected = $expectations[$role] ? 'allow' : 'deny';

            $rows[] = [
                'endpoint' => $endpoint,
                'role' => $role,
                'method' => $method,
                'expected' => $expected,
                'decision' => $decision,
                'status' => $status,
                'correct' => $decision === $expected,
                'false_positive' => $expected === 'deny' && $decision === 'allow',
                'false_negative' => $expected === 'allow' && $decision !== 'allow',
                'duration_ms' => round($elapsedMs, 2),
            ];
        }
    }

    // ── Report ───────────────────────────────────────────────────────────────
    $rows = collect($rows);
    $expectedDeny = $rows->where('expected', 'deny')->count();
    $expectedAllow = $rows->where('expected', 'allow')->count();

    $report = [
        'experiment' => 'E2 RBAC enforcement',
        'generated_at' => now()->toISOString(),
        'database' => DB::connection()->getDriverName(),
        'rls_enabled' => DB::connection()->getDriverName() === 'pgsql' && config('tenancy.row_level_security.enabled'),
        'decisions' => $rows->count(),
        'correct' => $rows->where('correct', true)->count(),
        'correct_decision_rate' => round($rows->where('correct', true)->count() / $rows->count(), 4),
        'false_positives' => $rows->where('false_positive', true)->count(),
        'false_positive_rate' => $expectedDeny ? round($rows->where('false_positive', true)->count() / $expectedDeny, 4) : 0,
        'false_negatives' => $rows->where('false_negative', true)->count(),
        'false_negative_rate' => $expectedAllow ? round($rows->where('false_negative', true)->count() / $expectedAllow, 4) : 0,
        'mismatches' => $rows->where('correct', false)->values()->all(),
        'rows' => $rows->all(),
    ];

    $directory = storage_path('app/research/e2');
    File::ensureDirectoryExists($directory);
    File::put($directory.'/e2-rbac-'.$report['database'].'-'.now()->format('Ymd-His-u').'.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    expect($report['mismatches'])->toBe([], 'RBAC mismatches: '.json_encode($report['mismatches'], JSON_PRETTY_PRINT))
        ->and($report['decisions'])->toBe(count($matrix['roles']) * count($matrix['endpoints']));
})->repeat(researchRuns());
