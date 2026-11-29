<?php

namespace App\Console\Commands;

use App\Enums\GuardianRelationship;
use App\Enums\MorphAlias;
use App\Enums\SchoolRole;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Support\Tenancy\SchemaPerTenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeded synthetic multi-tenant dataset for the experiments (proposal §7).
 *
 * Creates N schools through the normal onboarding pipeline (roles, permissions, class
 * structure), then bulk-inserts users, enrolments, attendance, scores, invoices and
 * announcements per school. Bulk inserts bypass model events, so seeding is not audited.
 * The data is deterministic for a given --seed. A manifest describing every school
 * (domain, sample accounts, ids for API calls, optional tokens) is written for the
 * load-test harness. No real pupil data is used.
 */
#[Signature('research:seed
    {--schools=10 : Number of schools (tenants)}
    {--pupils=500 : Pupils per school}
    {--teachers=30 : Teachers per school}
    {--parents=100 : Parents per school (each linked to one or two pupils)}
    {--classes=10 : Academic classes per school}
    {--subjects=6 : Subjects per school}
    {--days=10 : School days of attendance history}
    {--spare-profiles=0 : Unenrolled student profiles per school, listed in the manifest for enrolment (POST /pupils) load tests}
    {--prefix=research : Subdomain prefix for the generated schools}
    {--password=password : Password for every generated account}
    {--seed=2026 : Random seed (same seed, same dataset)}
    {--tokens : Issue API tokens for sample accounts and write them to the manifest}
    {--fresh : Delete previously generated schools with this prefix first}
    {--force : Allow running in production}')]
#[Description('Generate the synthetic multi-tenant research dataset and its manifest')]
class SeedResearchDataset extends Command
{
    private const CHUNK = 1000;

    /** @var list<string> */
    private const FIRST_NAMES = ['Adaeze', 'Chinedu', 'Ngozi', 'Emeka', 'Ifeoma', 'Obinna', 'Chiamaka', 'Tunde', 'Folake', 'Bola', 'Kemi', 'Segun', 'Yetunde', 'Ayodele', 'Aisha', 'Ibrahim', 'Fatima', 'Musa', 'Zainab', 'Abdullahi', 'Hauwa', 'Uche', 'Kelechi', 'Funmilayo', 'Tobi', 'Damilola', 'Amina', 'Usman', 'Nneka', 'Ebuka'];

    /** @var list<string> */
    private const LAST_NAMES = ['Okafor', 'Adeyemi', 'Bello', 'Eze', 'Ogunleye', 'Abubakar', 'Nwosu', 'Olawale', 'Ibrahim', 'Okeke', 'Adebayo', 'Mohammed', 'Chukwu', 'Afolabi', 'Yusuf', 'Obi', 'Balogun', 'Danjuma', 'Onyeka', 'Lawal'];

    /** @var list<string> */
    private const SUBJECTS = ['Mathematics', 'English Language', 'Basic Science', 'Social Studies', 'Civic Education', 'Computer Studies', 'Agricultural Science', 'Yoruba', 'Igbo', 'Hausa', 'French', 'Christian Religious Studies', 'Islamic Religious Studies', 'Physical and Health Education'];

    private string $passwordHash;

    private string $userMorph;

    /** @var array<int, array<string, mixed>> */
    private array $manifest = [];

    private SchemaPerTenant $schemaPerTenant;

    public function handle(SchemaPerTenant $schemaPerTenant): int
    {
        $this->schemaPerTenant = $schemaPerTenant;

        if (app()->isProduction() && ! $this->option('force')) {
            $this->components->error('Refusing to generate synthetic data in production (use --force).');

            return self::FAILURE;
        }

        mt_srand((int) $this->option('seed'));

        // Onboarding normally runs queued; run it inline so each school is ready immediately.
        config(['queue.default' => 'sync', 'broadcasting.default' => 'null']);

        $this->passwordHash = Hash::make((string) $this->option('password'));
        $this->userMorph = (new User)->getMorphClass();

        if ($this->option('fresh')) {
            $this->deleteGeneratedSchools();
        }

        $schools = (int) $this->option('schools');
        $started = microtime(true);

        $this->withProgressBar(range(1, $schools), function (int $index): void {
            $this->manifest[] = $this->seedSchool($index);
        });

        $this->newLine(2);
        $path = $this->writeManifest();

        $this->components->twoColumnDetail('Schools', (string) $schools);
        $this->components->twoColumnDetail('Pupils per school', $this->option('pupils'));
        $this->components->twoColumnDetail('Teachers per school', $this->option('teachers'));
        $this->components->twoColumnDetail('Duration', round(microtime(true) - $started, 1).'s');
        $this->components->twoColumnDetail('Manifest', $path);

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function seedSchool(int $index): array
    {
        $slug = sprintf('%s-%03d', $this->option('prefix'), $index);
        $domain = $slug.'.'.config('app.domain');

        if (DB::table('domains')->where('domain', $domain)->exists()) {
            $this->components->warn("{$domain} already exists, skipping (use --fresh to regenerate).");

            return ['domain' => $domain, 'skipped' => true];
        }

        $admin = User::query()->create([
            'name' => "Research Admin {$index}",
            'email' => "admin@{$slug}.test",
            'password' => (string) $this->option('password'),
            'email_verified_at' => now(),
        ]);

        $school = School::query()->create([
            'name' => sprintf('Research School %03d', $index),
            'email' => "office@{$slug}.test",
            'school_divisions' => ['primary', 'junior_secondary'],
        ]);
        $school->domains()->create(['domain' => $domain]);
        $admin->schools()->syncWithoutDetaching([$school->id]);

        // Appoint the admin only once they belong to the school, as registration does: the
        // update runs the AssignSchoolAdmin pipeline, which looks the admin up among members.
        $school->update(['school_admin_id' => $admin->id]);

        return $school->run(fn () => $this->populate($school, $slug, $domain, $admin));
    }

    /**
     * @return array<string, mixed>
     */
    private function populate(School $school, string $slug, string $domain, User $admin): array
    {
        $now = now();

        // ── Academic structure (models: small, keeps observers/defaults) ─────
        $session = AcademicSession::query()->create(['name' => $now->year.'/'.($now->year + 1), 'year' => $now->year, 'status' => 'active']);
        $term = Term::query()->create([
            'academic_session_id' => $session->id,
            'name' => 'First Term',
            'start_date' => $now->copy()->subMonth()->toDateString(),
            'end_date' => $now->copy()->addMonths(2)->toDateString(),
            'status' => 'active',
        ]);

        $schoolClasses = SchoolClass::query()->orderBy('level')->get();
        $classes = collect(range(0, (int) $this->option('classes') - 1))->map(function (int $i) use ($schoolClasses, $session) {
            $schoolClass = $schoolClasses[$i % $schoolClasses->count()];
            $armName = chr(65 + intdiv($i, $schoolClasses->count()));
            $arm = ClassArm::query()->firstOrCreate(
                ['school_class_id' => $schoolClass->id, 'code' => 'ARM-'.$armName],
                ['name' => $armName],
            );

            return AcademicClass::query()->create([
                'academic_session_id' => $session->id,
                'school_class_id' => $schoolClass->id,
                'class_arm_id' => $arm->id,
                'name' => "{$schoolClass->name} {$armName}",
            ]);
        });

        $subjects = collect(array_slice(self::SUBJECTS, 0, (int) $this->option('subjects')))
            ->map(fn (string $name, int $i) => Subject::query()->create([
                'name' => $name,
                'code' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 3)).sprintf('%03d', $i + 1),
            ]));

        // Classes receive the school's configured default score types on creation
        // (config school.default_score_types); only fall back when none are configured.
        $scoreTypes = $classes->mapWithKeys(function (AcademicClass $class) {
            $types = ScoreType::query()->where('academic_class_id', $class->id)->get();

            if ($types->isEmpty()) {
                $types = collect([
                    ScoreType::query()->create(['academic_class_id' => $class->id, 'name' => 'Continuous Assessment', 'code' => 'CA', 'max_score' => 40, 'position' => 1]),
                    ScoreType::query()->create(['academic_class_id' => $class->id, 'name' => 'Examination', 'code' => 'EXAM', 'max_score' => 60, 'position' => 2]),
                ]);
            }

            return [$class->id => $types];
        });

        // ── People (bulk) ────────────────────────────────────────────────────
        $people = [
            SchoolRole::HEAD_TEACHER->value => $this->createUsers($school, $slug, 'headteacher', 1),
            SchoolRole::TEACHER->value => $this->createUsers($school, $slug, 'teacher', (int) $this->option('teachers')),
            SchoolRole::PUPIL->value => $this->createUsers($school, $slug, 'pupil', (int) $this->option('pupils')),
            SchoolRole::PARENT->value => $this->createUsers($school, $slug, 'parent', (int) $this->option('parents')),
        ];

        foreach ($people as $roleName => $userIds) {
            $this->assignRole($school, $roleName, $userIds);
        }

        $pupilIds = $people[SchoolRole::PUPIL->value];
        $teacherIds = $people[SchoolRole::TEACHER->value];

        // ── Enrolment ────────────────────────────────────────────────────────
        $this->bulkInsert('student_profiles', array_map(fn (int $userId, int $n) => [
            'uuid' => (string) Str::uuid(), 'school_id' => $school->id, 'user_id' => $userId,
            'admission_number' => sprintf('ADM/%s/%05d', strtoupper($slug), $n + 1),
            'admission_date' => $now->toDateString(), 'status' => 'active', 'is_active' => true,
            'created_at' => $now, 'updated_at' => $now,
        ], $pupilIds, array_keys($pupilIds)));

        $classIds = $classes->pluck('id')->all();
        $this->bulkInsert('academic_students', array_map(fn (int $userId, int $n) => [
            'uuid' => (string) Str::uuid(), 'school_id' => $school->id, 'user_id' => $userId,
            'academic_class_id' => $classIds[$n % count($classIds)], 'enrolled_by' => $admin->id,
            'enrolled_at' => $now->toDateString(), 'status' => 'enrolled', 'is_active' => true,
            'created_at' => $now, 'updated_at' => $now,
        ], $pupilIds, array_keys($pupilIds)));

        $enrolments = DB::table('academic_students')->where('school_id', $school->id)->orderBy('id')->get(['id', 'uuid', 'user_id', 'academic_class_id']);

        $guardianRows = [];
        foreach ($people[SchoolRole::PARENT->value] as $n => $parentId) {
            foreach (array_slice($pupilIds, $n * 2 % max(count($pupilIds), 1), mt_rand(1, 2)) as $childId) {
                $guardianRows[] = [
                    'uuid' => (string) Str::uuid(), 'school_id' => $school->id, 'student_id' => $childId,
                    'guardian_id' => $parentId, 'relationship' => GuardianRelationship::GUARDIAN->value, 'is_primary' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }
        $this->bulkInsert('guardians', $guardianRows);

        // ── Attendance (last N weekdays) ─────────────────────────────────────
        $days = collect(range(0, 60))->map(fn (int $d) => $now->copy()->subDays($d))
            ->reject(fn (Carbon $date) => $date->isWeekend())
            ->take((int) $this->option('days'))
            ->map->toDateString();

        $this->bulkInsertGenerated('attendances', function () use ($enrolments, $days, $school, $now) {
            foreach ($enrolments as $enrolment) {
                foreach ($days as $date) {
                    $present = mt_rand(1, 100) <= 92;
                    yield [
                        'uuid' => (string) Str::uuid(), 'school_id' => $school->id,
                        'attendable_type' => MorphAlias::AcademicStudent->value, 'attendable_id' => $enrolment->id,
                        'contextable_type' => MorphAlias::AcademicClass->value, 'contextable_id' => $enrolment->academic_class_id,
                        'date' => $date, 'status' => $present ? 'present' : 'absent',
                        'is_late' => $present && mt_rand(1, 100) <= 8, 'is_excused' => ! $present && mt_rand(1, 100) <= 50,
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
        });

        // ── Grading ──────────────────────────────────────────────────────────
        $this->bulkInsertGenerated('scores', function () use ($enrolments, $subjects, $scoreTypes, $term, $teacherIds, $school, $now) {
            foreach ($enrolments as $enrolment) {
                foreach ($subjects as $subject) {
                    foreach ($scoreTypes[$enrolment->academic_class_id] as $scoreType) {
                        yield [
                            'uuid' => (string) Str::uuid(), 'school_id' => $school->id, 'term_id' => $term->id,
                            'academic_student_id' => $enrolment->id, 'subject_id' => $subject->id,
                            'score_type_id' => $scoreType->id,
                            'score' => round(mt_rand(35, 100) / 100 * (float) $scoreType->max_score, 2),
                            'recorded_by' => $teacherIds[array_rand($teacherIds)],
                            'created_at' => $now, 'updated_at' => $now,
                        ];
                    }
                }
            }
        });

        // ── Fees ─────────────────────────────────────────────────────────────
        $this->bulkInsert('invoices', array_map(function (int $userId, int $n) use ($school, $slug, $session, $term, $admin, $now) {
            $total = [45000, 60000, 75000, 90000][$n % 4];
            $paid = [0, $total / 2, $total][mt_rand(0, 2)];

            return [
                'uuid' => (string) Str::uuid(), 'school_id' => $school->id,
                'invoice_number' => sprintf('INV/%s/%05d', strtoupper($slug), $n + 1), 'type' => 'school_fee',
                'user_id' => $userId, 'academic_session_id' => $session->id, 'term_id' => $term->id,
                'subtotal' => $total, 'discount_total' => 0, 'total' => $total, 'balance' => $total - $paid,
                'status' => $paid === 0 ? 'pending' : ($paid < $total ? 'partial' : 'paid'),
                'due_date' => $now->copy()->addWeeks(4)->toDateString(), 'generated_by' => $admin->id,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }, $pupilIds, array_keys($pupilIds)));

        $this->bulkInsert('invoice_items', DB::table('invoices')->where('school_id', $school->id)->get(['id', 'total'])
            ->map(fn (object $invoice) => [
                'uuid' => (string) Str::uuid(), 'school_id' => $school->id, 'invoice_id' => $invoice->id,
                'title' => 'Tuition', 'category' => 'tuition', 'quantity' => 1,
                'unit_amount' => $invoice->total, 'total_amount' => $invoice->total,
                'created_at' => $now, 'updated_at' => $now,
            ])->all());

        // ── Communication ────────────────────────────────────────────────────
        $this->bulkInsert('announcements', array_map(fn (int $n) => [
            'uuid' => (string) Str::uuid(), 'school_id' => $school->id, 'author_id' => $admin->id,
            'title' => "Notice {$n}", 'body' => 'Synthetic announcement for the research dataset.',
            'type' => 'info', 'target_audience' => json_encode(['all']),
            'published_at' => $now->copy()->subDays($n), 'created_at' => $now, 'updated_at' => $now,
        ], range(1, 5)));

        // ── Spare profiles (created last so --spare-profiles=0 leaves the dataset unchanged) ──
        $spareProfiles = $this->createSpareProfiles($school, $slug, (int) $this->option('spare-profiles'));

        return $this->describeSchool($school, $domain, $admin, $people, $classes, $subjects, $term, $enrolments, $spareProfiles);
    }

    /**
     * Bulk-create users and their school membership. Returns user ids in creation order.
     *
     * @return list<int>
     */
    private function createUsers(School $school, string $slug, string $kind, int $count): array
    {
        if ($count <= 0) {
            return [];
        }

        $now = now();
        $emails = array_map(fn (int $n) => sprintf('%s%04d@%s.test', $kind, $n, $slug), range(1, $count));

        $this->bulkInsert('users', array_map(fn (string $email) => [
            'name' => self::FIRST_NAMES[mt_rand(0, count(self::FIRST_NAMES) - 1)].' '.self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)],
            'email' => $email, 'password' => $this->passwordHash, 'email_verified_at' => $now,
            'current_school_id' => $school->id, 'created_at' => $now, 'updated_at' => $now,
        ], $emails));

        $ids = DB::table('users')->whereIn('email', $emails)->orderBy('id')->pluck('id')->all();

        $this->bulkInsert('schoolables', array_map(fn (int $id) => [
            'schoolable_type' => $this->userMorph, 'schoolable_id' => $id, 'school_id' => $school->id,
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ], $ids));

        return $ids;
    }

    /**
     * @param  list<int>  $userIds
     */
    private function assignRole(School $school, string $roleName, array $userIds): void
    {
        $roleId = Role::withoutGlobalScopes()->where('school_id', $school->id)->where('name', $roleName)->value('id');

        $this->bulkInsert(config('permission.table_names.model_has_roles'), array_map(fn (int $id) => [
            'role_id' => $roleId, 'model_type' => $this->userMorph,
            config('permission.column_names.model_morph_key') => $id,
            config('permission.column_names.team_foreign_key') => $school->id,
        ], $userIds));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function bulkInsert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function bulkInsertGenerated(string $table, callable $generator): void
    {
        $buffer = [];

        foreach ($generator() as $row) {
            $buffer[] = $row;

            if (count($buffer) === self::CHUNK) {
                DB::table($table)->insert($buffer);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            DB::table($table)->insert($buffer);
        }
    }

    /**
     * Everything the load-test harness needs to address this school.
     *
     * @return array<string, mixed>
     */
    /**
     * Student profiles that are not enrolled in any class yet, each enrolable exactly once
     * through POST /pupils. Load tests consume them; a run needs one per enrolment request.
     *
     * @return list<string> profile uuids
     */
    private function createSpareProfiles(School $school, string $slug, int $count): array
    {
        $userIds = $this->createUsers($school, $slug, 'applicant', $count);

        if ($userIds === []) {
            return [];
        }

        $now = now();
        $rows = array_map(fn (int $userId, int $n) => [
            'uuid' => (string) Str::uuid(), 'school_id' => $school->id, 'user_id' => $userId,
            'admission_number' => sprintf('SPR/%s/%05d', strtoupper($slug), $n + 1),
            'admission_date' => $now->toDateString(), 'status' => 'active', 'is_active' => true,
            'created_at' => $now, 'updated_at' => $now,
        ], $userIds, array_keys($userIds));

        $this->bulkInsert('student_profiles', $rows);

        return array_column($rows, 'uuid');
    }

    private function describeSchool(School $school, string $domain, User $admin, array $people, $classes, $subjects, Term $term, $enrolments, array $spareProfiles = []): array
    {
        $sample = fn (string $role) => User::query()->withoutGlobalScopes()->find($people[$role][0] ?? null);

        $accounts = array_filter([
            'school-admin' => $admin,
            'head-teacher' => $sample(SchoolRole::HEAD_TEACHER->value),
            'teacher' => $sample(SchoolRole::TEACHER->value),
            'parent' => $sample(SchoolRole::PARENT->value),
            'pupil' => $sample(SchoolRole::PUPIL->value),
        ]);

        return [
            'school_id' => $school->id,
            'name' => $school->name,
            'domain' => $domain,
            'base_url' => 'http://'.$domain.$this->appPort().'/api/v1',
            'accounts' => collect($accounts)->map(fn (User $user) => array_filter([
                'email' => $user->email,
                'token' => $this->option('tokens')
                    ? $user->createToken('research-loadtest', ['read', 'write'], now()->addDays(30))->plainTextToken
                    : null,
            ]))->all(),
            'term_uuid' => $term->uuid,
            'subjects' => $subjects->pluck('uuid')->all(),
            'classes' => $classes->map(fn (AcademicClass $class) => [
                'uuid' => $class->uuid,
                'pupil_ids' => $enrolments->where('academic_class_id', $class->id)->pluck('id')->values()->all(),
                'pupil_uuids' => $enrolments->where('academic_class_id', $class->id)->pluck('uuid')->values()->all(),
                'score_type_ids' => ScoreType::query()->where('academic_class_id', $class->id)->pluck('id')->all(),
                'score_types' => ScoreType::query()->where('academic_class_id', $class->id)->orderBy('id')->get(['id', 'max_score'])
                    ->map(fn (ScoreType $type) => ['id' => $type->id, 'max' => (float) $type->max_score])->all(),
            ])->all(),
            'spare_profiles' => $spareProfiles,
            'counts' => [
                'pupils' => count($people[SchoolRole::PUPIL->value]),
                'teachers' => count($people[SchoolRole::TEACHER->value]),
                'parents' => count($people[SchoolRole::PARENT->value]),
            ],
        ];
    }

    private function writeManifest(): string
    {
        // One manifest per isolation model, so the RLS dataset and the E5 comparator's coexist.
        $isolation = (string) config('tenancy.isolation', 'rls');
        $path = 'research/dataset-'.$this->option('prefix').($isolation === 'rls' ? '' : '-'.$isolation).'.json';

        Storage::disk('local')->put($path, json_encode([
            'generated_at' => now()->toISOString(),
            'isolation' => $isolation,
            'options' => collect($this->options())->only(['schools', 'pupils', 'teachers', 'parents', 'classes', 'subjects', 'days', 'spare-profiles', 'prefix', 'seed'])->all(),
            'password' => $this->option('password'),
            'schools' => array_values(array_filter($this->manifest, fn (array $school) => ! ($school['skipped'] ?? false))),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return Storage::disk('local')->path($path);
    }

    /**
     * ":port" of APP_URL when it is not the scheme's default (the E5 comparator serves on 8081).
     */
    private function appPort(): string
    {
        $port = parse_url((string) config('app.url'), PHP_URL_PORT);

        return $port === null || $port === 80 ? '' : ':'.$port;
    }

    /**
     * Remove previously generated schools and their users. Uses plain deletes (cascading
     * foreign keys) so no tenant-deletion jobs run.
     *
     * Schema-per-tenant comparator: each school's schema is dropped in its own statement, not
     * inside the transaction below. Dropping many schools' schemas (45 tables each, plus their
     * indexes) in one transaction holds every lock at once and exhausts PostgreSQL's lock table
     * ("out of shared memory", max_locks_per_transaction). DROP SCHEMA IF EXISTS is atomic and
     * idempotent, so an interrupted run is completed by running --fresh again.
     */
    private function deleteGeneratedSchools(): void
    {
        $prefix = $this->option('prefix');
        $schoolIds = DB::table('domains')->where('domain', 'like', $prefix.'-%')->pluck('tenant_id')->all();

        if ($this->schemaPerTenant->isEnabled()) {
            foreach ($schoolIds as $schoolId) {
                $this->schemaPerTenant->drop($schoolId);
            }
        }

        DB::transaction(function () use ($schoolIds, $prefix) {
            DB::table('schools')->whereIn('id', $schoolIds)->delete();
            DB::table('users')->where('email', 'like', '%@'.$prefix.'-%.test')->delete();
        });

        $this->components->info(sprintf('Deleted %d generated school(s).', count($schoolIds)));
    }
}
