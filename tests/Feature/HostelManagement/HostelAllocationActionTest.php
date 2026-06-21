<?php

use App\Models\School;
use App\Models\User;
use App\Modules\School\HostelManagement\Actions\CreateHostelAllocation;
use App\Modules\School\HostelManagement\Actions\UpdateHostelAllocation;
use App\Modules\School\HostelManagement\Enums\HostelAllocationStatus;
use App\Modules\School\HostelManagement\Models\Hostel;
use App\Modules\School\HostelManagement\Models\HostelRoom;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Database\Seeders\PermissionSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->school = School::factory()->create();
    tenancy()->initialize($this->school);

    $this->session = AcademicSession::create(['name' => '2026/2027', 'year' => 2026]);
    $this->hostel = Hostel::factory()->create();
    $this->room = HostelRoom::factory()->for($this->hostel)->create(['capacity' => 1]);
});

afterEach(function () {
    tenancy()->end();
});

it('allocates a student to a room', function () {
    $student = User::factory()->create();

    $allocation = (new CreateHostelAllocation)->handle($this->room, [
        'user_id' => $student->id,
        'academic_session_id' => $this->session->id,
    ]);

    expect($allocation->status)->toBe(HostelAllocationStatus::ACTIVE)
        ->and($allocation->hostel_room_id)->toBe($this->room->id)
        ->and($allocation->user_id)->toBe($student->id)
        ->and($allocation->school_id)->toBe($this->school->id);
});

it('prevents allocating beyond room capacity', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    (new CreateHostelAllocation)->handle($this->room, [
        'user_id' => $first->id,
        'academic_session_id' => $this->session->id,
    ]);

    expect(fn () => (new CreateHostelAllocation)->handle($this->room, [
        'user_id' => $second->id,
        'academic_session_id' => $this->session->id,
    ]))->toThrow(ValidationException::class);
});

it('checks out the previous active allocation when reallocating a student for the same session', function () {
    $student = User::factory()->create();
    $otherRoom = HostelRoom::factory()->for($this->hostel)->create(['capacity' => 1]);

    $first = (new CreateHostelAllocation)->handle($this->room, [
        'user_id' => $student->id,
        'academic_session_id' => $this->session->id,
    ]);

    $second = (new CreateHostelAllocation)->handle($otherRoom, [
        'user_id' => $student->id,
        'academic_session_id' => $this->session->id,
    ]);

    $first = $first->fresh()->withTrashed()->find($first->id);

    expect($first->status)->toBe(HostelAllocationStatus::CHECKED_OUT)
        ->and($first->checked_out_at)->not->toBeNull()
        ->and($first->trashed())->toBeTrue()
        ->and($second->status)->toBe(HostelAllocationStatus::ACTIVE);
});

it('updates allocation bed number and notes', function () {
    $student = User::factory()->create();

    $allocation = (new CreateHostelAllocation)->handle($this->room, [
        'user_id' => $student->id,
        'academic_session_id' => $this->session->id,
    ]);

    $updated = (new UpdateHostelAllocation)->handle($allocation, [
        'bed_number' => 'Bed 12',
        'notes' => 'Top bunk',
    ]);

    expect($updated->bed_number)->toBe('Bed 12')
        ->and($updated->notes)->toBe('Top bunk');
});
