<?php

/**
 * E1 (application level) — `exists` validation cannot reference another school's records.
 *
 * Previously rules such as `exists:academic_students,id` accepted ids from any school, so
 * forms (attendance, scores, enrolment, hostel, transport…) could be pointed at foreign
 * records. The TenantAwareValidator confines every `exists` rule to the current school.
 */

use App\Models\School;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Validation\TenantAwareValidator;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->schoolA = schoolWithDomain('alpha');
    $this->schoolB = schoolWithDomain('beta');

    $this->pupilA = inSchool($this->schoolA, fn () => AcademicStudent::factory()->create());
    $this->pupilB = inSchool($this->schoolB, fn () => AcademicStudent::factory()->create());
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

function passesInSchool(School $school, mixed $value, array $rule): bool
{
    return inSchool($school, fn () => Validator::make(['value' => $value], ['value' => $rule])->passes());
}

it('uses the tenant-aware validator', function () {
    expect(Validator::make([], []))->toBeInstanceOf(TenantAwareValidator::class);
});

it('accepts records of the current school', function () {
    expect(passesInSchool($this->schoolA, $this->pupilA->id, ['exists:academic_students,id']))->toBeTrue();
});

it('rejects records of another school in string and object rules', function () {
    expect(passesInSchool($this->schoolA, $this->pupilB->id, ['exists:academic_students,id']))->toBeFalse()
        ->and(passesInSchool($this->schoolA, $this->pupilB->id, [Rule::exists('academic_students', 'id')]))->toBeFalse()
        ->and(passesInSchool($this->schoolA, $this->pupilB->academic_class_id, ['exists:'.AcademicClass::class.',id']))->toBeFalse();
});

it('rejects arrays that mix in another school record', function () {
    $validator = inSchool($this->schoolA, fn () => Validator::make(
        ['ids' => [$this->pupilA->id, $this->pupilB->id]],
        ['ids' => ['array', 'exists:academic_students,id']],
    ));

    expect(inSchool($this->schoolA, fn () => $validator->passes()))->toBeFalse();
});

it('keeps explicit rule constraints working', function () {
    expect(passesInSchool($this->schoolA, $this->pupilA->id, [
        Rule::exists('academic_students', 'id')->where('academic_class_id', $this->pupilA->academic_class_id),
    ]))->toBeTrue()
        ->and(passesInSchool($this->schoolA, $this->pupilA->id, [
            Rule::exists('academic_students', 'id')->where('academic_class_id', 0),
        ]))->toBeFalse();
});

it('accepts shared platform catalogue rows', function () {
    $catalogId = DB::table('grading_systems')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'school_id' => null,
        'is_system' => true,
        'name' => 'Platform Catalogue',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(passesInSchool($this->schoolA, $catalogId, ['exists:grading_systems,id']))->toBeTrue();
});

it('only accepts users who are members of the current school', function () {
    $member = schoolMember($this->schoolA);
    $outsider = User::factory()->create();

    expect(passesInSchool($this->schoolA, $member->id, ['exists:users,id']))->toBeTrue()
        ->and(passesInSchool($this->schoolA, $outsider->id, ['exists:users,id']))->toBeFalse()
        ->and(passesInSchool($this->schoolB, $member->id, ['exists:users,id']))->toBeFalse();
});

it('leaves validation outside a school unchanged', function () {
    expect(Validator::make(['value' => $this->pupilB->id], ['value' => 'exists:academic_students,id'])->passes())->toBeTrue()
        ->and(Validator::make(['value' => User::factory()->create()->id], ['value' => 'exists:users,id'])->passes())->toBeTrue();
});
