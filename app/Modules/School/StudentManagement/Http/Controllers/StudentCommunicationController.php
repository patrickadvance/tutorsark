<?php

namespace App\Modules\School\StudentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\StudentManagement\Permissions\StudentCommunicationPermissions;
use App\Modules\School\StudentManagement\Http\Requests\StoreStudentCommunicationRequest;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentCommunication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class StudentCommunicationController extends Controller
{
    // ── Authorization helpers ─────────────────────────────────────────────────

    private function isGuardianOf(AcademicStudent $academicStudent): bool
    {
        return Guardian::where('student_id', $academicStudent->user_id)
            ->where('guardian_id', Auth::id())
            ->exists();
    }

    private function isStaff(): bool
    {
        return Auth::user()->hasPermissionTo(StudentCommunicationPermissions::EDIT_STUDENT_COMMUNICATIONS->value);
    }

    // ── Actions ───────────────────────────────────────────────────────────────

    public function index(AcademicStudent $academicStudent): Response
    {
        $isGuardian = $this->isGuardianOf($academicStudent);
        $isStaff    = $this->isStaff();

        abort_unless(
            $isStaff || $isGuardian || Auth::user()->hasPermissionTo(StudentCommunicationPermissions::VIEW_STUDENT_COMMUNICATIONS->value),
            403
        );

        $academicStudent->load([
            'user:id,name',
            'user.profile:user_id,avatar',
            'academicClass.session:id,uuid,name',
            'academicClass.arm.schoolClass:id,name',
        ]);

        $guardianUserIds = Guardian::where('student_id', $academicStudent->user_id)
            ->pluck('guardian_id')
            ->toArray();

        $entries = StudentCommunication::where('academic_student_id', $academicStudent->id)
            ->with(['author:id,name', 'author.profile:user_id,avatar', 'acknowledgedBy:id,name', 'acknowledgedBy.profile:user_id,avatar'])
            ->latest()
            ->get()
            ->map(fn (StudentCommunication $entry) => [
                'uuid'                    => $entry->uuid,
                'type'                    => $entry->type,
                'body'                    => $entry->body,
                'created_by'              => $entry->created_by,
                'from_guardian'           => in_array($entry->created_by, $guardianUserIds),
                'requires_acknowledgment' => $entry->requires_acknowledgment,
                'acknowledged_at'         => $entry->acknowledged_at?->toISOString(),
                'acknowledgment_note'     => $entry->acknowledgment_note,
                'author'                  => $entry->author
                    ? ['id' => $entry->author->id, 'name' => $entry->author->name, 'avatar' => $entry->author->avatar]
                    : null,
                'acknowledged_by'         => $entry->acknowledgedBy
                    ? ['id' => $entry->acknowledgedBy->id, 'name' => $entry->acknowledgedBy->name, 'avatar' => $entry->acknowledgedBy->avatar]
                    : null,
                'created_at'              => $entry->created_at->toISOString(),
            ]);

        return Inertia::render('school/modules/student-management/academic-students/CommunicationBook', [
            'enrollment'  => [
                'uuid' => $academicStudent->uuid,
                'user' => $academicStudent->user
                    ? ['id' => $academicStudent->user->id, 'name' => $academicStudent->user->name, 'avatar' => $academicStudent->user->avatar]
                    : null,
                'academic_class' => $academicStudent->academicClass ? [
                    'uuid'    => $academicStudent->academicClass->uuid,
                    'name'    => $academicStudent->academicClass->name,
                    'session' => $academicStudent->academicClass->session
                        ? ['uuid' => $academicStudent->academicClass->session->uuid, 'name' => $academicStudent->academicClass->session->name]
                        : null,
                ] : null,
            ],
            'entries'     => $entries,
            'typeOptions' => StudentCommunication::typeOptions(),
            'canWrite'    => $isStaff,
            'isGuardian'  => $isGuardian,
        ]);
    }

    public function store(StoreStudentCommunicationRequest $request, AcademicStudent $academicStudent): RedirectResponse
    {
        $isGuardian = $this->isGuardianOf($academicStudent);

        abort_unless($this->isStaff() || $isGuardian, 403);

        StudentCommunication::create([
            'academic_student_id'     => $academicStudent->id,
            'type'                    => $request->validated('type'),
            'body'                    => $request->validated('body'),
            'requires_acknowledgment' => $request->validated('requires_acknowledgment', false),
            'created_by'              => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Entry added to communication book.');
    }

    public function acknowledge(Request $request, AcademicStudent $academicStudent, StudentCommunication $communication): RedirectResponse
    {
        $isGuardian = $this->isGuardianOf($academicStudent);
        $isStaff    = $this->isStaff();

        abort_unless($isStaff || $isGuardian, 403);
        abort_if($communication->academic_student_id !== $academicStudent->id, 404);
        abort_if($communication->isAcknowledged(), 422, 'Already acknowledged.');
        abort_if((int) $communication->created_by === (int) Auth::id(), 403, 'You cannot acknowledge your own entry.');

        $validated = $request->validate([
            'acknowledgment_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $communication->update([
            'acknowledged_at'     => now(),
            'acknowledged_by'     => Auth::id(),
            'acknowledgment_note' => $validated['acknowledgment_note'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Entry acknowledged.');
    }

    public function destroy(AcademicStudent $academicStudent, StudentCommunication $communication): RedirectResponse
    {
        $isGuardian = $this->isGuardianOf($academicStudent);
        $isStaff    = $this->isStaff();

        abort_if($communication->academic_student_id !== $academicStudent->id, 404);

        // Staff can delete any entry; guardians can only delete their own entries
        $canDelete = $isStaff
            || ($isGuardian && (int) $communication->created_by === (int) Auth::id());

        abort_unless($canDelete, 403);

        $communication->delete();

        return redirect()->back()->with('success', 'Entry deleted.');
    }
}
