<?php

/**
 * /api/v1 core modules: enrolment, attendance, grading, fees and communication.
 * Covers RBAC decisions (E2), resource-level authorisation and tenant scoping (E1).
 */

use App\Enums\SchoolRole;
use App\Models\School;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FinanceManagement\Models\Invoice;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Modules\School\SubjectManagement\Models\Subject;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake([DeliverAnnouncementJob::class]);
    $this->seed(PermissionSeeder::class);

    $this->school = schoolWithDomain('alpha');
    $this->otherSchool = schoolWithDomain('beta');

    [$this->class, $this->pupils] = inSchool($this->school, function () {
        $class = AcademicClass::factory()->create();

        return [$class, AcademicStudent::factory()->count(3)->for($class)->create()];
    });

    $this->foreignClass = inSchool($this->otherSchool, fn () => AcademicClass::factory()->create());
});

/**
 * Bearer headers for a fresh member holding the given role.
 *
 * @return array<string, string>
 */
function asRole(School $school, SchoolRole $role, array $abilities = ['read', 'write']): array
{
    return ['Authorization' => 'Bearer '.apiToken(schoolMember($school, $role), $abilities)];
}

// ── Enrolment ────────────────────────────────────────────────────────────────

it('lists pupils for staff with enrolment access', function () {
    $this->getJson(schoolApi($this->school, 'pupils?class='.$this->class->uuid), asRole($this->school, SchoolRole::TEACHER))
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure(['data' => [['uuid', 'id', 'name', 'class' => ['uuid', 'name'], 'status']], 'meta', 'links']);
});

it('forbids parents and pupils from listing pupils', function (SchoolRole $role) {
    $this->getJson(schoolApi($this->school, 'pupils'), asRole($this->school, $role))->assertForbidden();
})->with([SchoolRole::PARENT, SchoolRole::PUPIL]);

it('returns 404 for a pupil of another school', function () {
    $foreignPupil = inSchool($this->otherSchool, fn () => AcademicStudent::factory()->for($this->foreignClass)->create());

    $this->getJson(schoolApi($this->school, 'pupils/'.$foreignPupil->uuid), asRole($this->school, SchoolRole::SCHOOL_ADMIN))
        ->assertNotFound();
});

it('lets the school admin enrol a pupil but not a teacher', function () {
    $profile = inSchool($this->school, fn () => StudentProfile::factory()->create());
    $payload = ['class' => $this->class->uuid, 'student_profile' => $profile->uuid];

    $this->postJson(schoolApi($this->school, 'pupils'), $payload, asRole($this->school, SchoolRole::TEACHER))
        ->assertForbidden();

    $this->postJson(schoolApi($this->school, 'pupils'), $payload, asRole($this->school, SchoolRole::SCHOOL_ADMIN))
        ->assertCreated()
        ->assertJsonPath('data.class.uuid', $this->class->uuid)
        ->assertJsonPath('data.status', 'enrolled');
});

it('rejects enrolling into another school class', function () {
    $profile = inSchool($this->school, fn () => StudentProfile::factory()->create());

    $this->postJson(schoolApi($this->school, 'pupils'), [
        'class' => $this->foreignClass->uuid,
        'student_profile' => $profile->uuid,
    ], asRole($this->school, SchoolRole::SCHOOL_ADMIN))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('academic_class_id');
});

// ── Attendance ───────────────────────────────────────────────────────────────

it('lets a teacher record and read the class register', function () {
    $headers = asRole($this->school, SchoolRole::TEACHER);
    $date = now()->toDateString();

    $this->postJson(schoolApi($this->school, "classes/{$this->class->uuid}/attendance"), [
        'date' => $date,
        'records' => $this->pupils->map(fn ($pupil, $index) => [
            'pupil_id' => $pupil->id,
            'status' => $index === 0 ? 'absent' : 'present',
        ])->all(),
    ], $headers)->assertCreated()->assertJsonCount(3, 'data');

    $this->getJson(schoolApi($this->school, "classes/{$this->class->uuid}/attendance?date={$date}"), $headers)
        ->assertOk()
        ->assertJsonPath('data.0.status', 'absent');

    expect(inSchool($this->school, fn () => Attendance::count()))->toBe(3);
});

it('rejects attendance for pupils outside the class or school', function () {
    $foreignPupil = inSchool($this->otherSchool, fn () => AcademicStudent::factory()->for($this->foreignClass)->create());

    $this->postJson(schoolApi($this->school, "classes/{$this->class->uuid}/attendance"), [
        'date' => now()->toDateString(),
        'records' => [['pupil_id' => $foreignPupil->id, 'status' => 'present']],
    ], asRole($this->school, SchoolRole::TEACHER))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('records.0.pupil_id');

    expect(inSchool($this->otherSchool, fn () => Attendance::count()))->toBe(0);
});

it('returns 404 for another school class register', function () {
    $this->getJson(schoolApi($this->school, "classes/{$this->foreignClass->uuid}/attendance"), asRole($this->school, SchoolRole::TEACHER))
        ->assertNotFound();
});

it('forbids parents from recording attendance', function () {
    $this->postJson(schoolApi($this->school, "classes/{$this->class->uuid}/attendance"), [
        'date' => now()->toDateString(),
        'records' => [['pupil_id' => $this->pupils->first()->id, 'status' => 'present']],
    ], asRole($this->school, SchoolRole::PARENT))->assertForbidden();
});

// ── Grading ──────────────────────────────────────────────────────────────────

it('lets a teacher enter scores within the score type maximum', function () {
    [$subject, $term, $scoreType] = inSchool($this->school, fn () => [
        Subject::factory()->create(),
        Term::factory()->create(['academic_session_id' => $this->class->academic_session_id]),
        ScoreType::factory()->for($this->class)->create(['max_score' => 40]),
    ]);

    $url = schoolApi($this->school, "classes/{$this->class->uuid}/subjects/{$subject->uuid}/terms/{$term->uuid}/scores");
    $headers = asRole($this->school, SchoolRole::TEACHER);
    $pupil = $this->pupils->first();

    $this->putJson($url, ['scores' => [['pupil_id' => $pupil->id, 'score_type_id' => $scoreType->id, 'score' => 35]]], $headers)
        ->assertOk()
        ->assertJsonPath('data.0.score', 35);

    $this->putJson($url, ['scores' => [['pupil_id' => $pupil->id, 'score_type_id' => $scoreType->id, 'score' => 41]]], $headers)
        ->assertUnprocessable();

    $this->putJson($url, ['scores' => [['pupil_id' => $pupil->id, 'score_type_id' => $scoreType->id, 'score' => 10]]], asRole($this->school, SchoolRole::PUPIL))
        ->assertForbidden();

    expect(inSchool($this->school, fn () => (float) Score::sole()->score))->toBe(35.0);
});

// ── Fees ─────────────────────────────────────────────────────────────────────

it('shows parents only their children invoices and bursars every invoice', function () {
    $parent = schoolMember($this->school, SchoolRole::PARENT);
    [$child, $stranger] = [$this->pupils[0]->user, $this->pupils[1]->user];

    [$childInvoice, $strangerInvoice] = inSchool($this->school, function () use ($parent, $child, $stranger) {
        Guardian::factory()->create(['guardian_id' => $parent->id, 'student_id' => $child->id]);

        return [
            Invoice::create(['user_id' => $child->id, 'type' => 'school_fee']),
            Invoice::create(['user_id' => $stranger->id, 'type' => 'school_fee']),
        ];
    });

    $parentHeaders = ['Authorization' => 'Bearer '.apiToken($parent)];

    $this->getJson(schoolApi($this->school, 'invoices'), $parentHeaders)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $childInvoice->uuid);

    $this->getJson(schoolApi($this->school, 'invoices/'.$strangerInvoice->uuid), $parentHeaders)->assertForbidden();
    $this->getJson(schoolApi($this->school, 'invoices/'.$childInvoice->uuid), $parentHeaders)->assertOk();

    $this->getJson(schoolApi($this->school, 'invoices'), asRole($this->school, SchoolRole::BURSAR))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('forbids teachers from seeing fees', function () {
    $this->getJson(schoolApi($this->school, 'invoices'), asRole($this->school, SchoolRole::TEACHER))->assertForbidden();
});

// ── Communication ────────────────────────────────────────────────────────────

it('lets the head teacher publish announcements that pupils can read', function () {
    $this->postJson(schoolApi($this->school, 'announcements'), [
        'title' => 'Inter-house sports',
        'body' => 'Sports day holds on Friday.',
        'type' => 'info',
        'target_audience' => ['all'],
    ], asRole($this->school, SchoolRole::HEAD_TEACHER))
        ->assertCreated()
        ->assertJsonPath('data.title', 'Inter-house sports');

    $pupilHeaders = asRole($this->school, SchoolRole::PUPIL);

    $this->getJson(schoolApi($this->school, 'announcements'), $pupilHeaders)
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->postJson(schoolApi($this->school, 'announcements'), [
        'title' => 'Hijack',
        'body' => 'No.',
        'type' => 'info',
        'target_audience' => ['all'],
    ], $pupilHeaders)->assertForbidden();
});

it('never shows another school announcements', function () {
    $this->postJson(schoolApi($this->otherSchool, 'announcements'), [
        'title' => 'Beta only',
        'body' => 'Private to beta.',
        'type' => 'info',
        'target_audience' => ['all'],
    ], asRole($this->otherSchool, SchoolRole::SCHOOL_ADMIN))->assertCreated();

    $this->getJson(schoolApi($this->school, 'announcements'), asRole($this->school, SchoolRole::SCHOOL_ADMIN))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
