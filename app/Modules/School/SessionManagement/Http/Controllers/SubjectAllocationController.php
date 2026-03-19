<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SessionManagement\Models\AcademicClass;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\SubjectManagement\Actions\CreateSubjectAllocation;
use App\Modules\School\SubjectManagement\Actions\UpdateSubjectAllocation;
use App\Modules\School\SubjectManagement\Http\Requests\StoreSubjectAllocationRequest;
use App\Modules\School\SubjectManagement\Http\Requests\UpdateSubjectAllocationRequest;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SubjectAllocationController extends Controller
{
    use AuthorizesRequests;

    public function index(AcademicClass $academic_class): Response
    {
        $this->authorize('viewAny', SubjectAllocation::class);

        $academic_class->load(['arm.schoolClass.division', 'session', 'classRoom']);

        $allocations = SubjectAllocation::where('academic_class_id', $academic_class->id)
            ->with(['subject', 'teacher'])
            ->get();

        $allocatedSubjectIds = $allocations->pluck('subject_id');

        $availableSubjects = Subject::where('is_active', true)
            ->whereNotIn('id', $allocatedSubjectIds)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type']);

        $teachers = StaffProfile::with('user')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (StaffProfile $s) => [
                'id'   => $s->user->id,
                'name' => $s->user->name,
            ]);

        return Inertia::render('school/modules/session-management/sessions/academic-classes/subjects/Index', [
            'academicClass'    => [
                'uuid'    => $academic_class->uuid,
                'name'    => $academic_class->name,
                'status'  => $academic_class->status,
                'session' => $academic_class->session
                    ? ['uuid' => $academic_class->session->uuid, 'name' => $academic_class->session->name]
                    : null,
            ],
            'allocations'       => $allocations->map(fn (SubjectAllocation $a) => [
                'uuid'    => $a->uuid,
                'subject' => ['id' => $a->subject->id, 'name' => $a->subject->name, 'code' => $a->subject->code, 'type' => $a->subject->type],
                'teacher' => $a->teacher ? ['id' => $a->teacher->id, 'name' => $a->teacher->name] : null,
            ]),
            'availableSubjects' => $availableSubjects,
            'teachers'          => $teachers,
        ]);
    }

    public function store(
        StoreSubjectAllocationRequest $request,
        AcademicClass                 $academic_class,
        CreateSubjectAllocation       $action
    ): RedirectResponse {
        $this->authorize('create', SubjectAllocation::class);

        $action->handle($academic_class, $request->validated());

        return back()->with('success', 'Subject allocated successfully.');
    }

    public function update(
        UpdateSubjectAllocationRequest $request,
        AcademicClass                  $academic_class,
        SubjectAllocation              $subject,
        UpdateSubjectAllocation        $action
    ): RedirectResponse {
        $this->authorize('update', $subject);

        $action->handle($subject, $request->validated());

        return back()->with('success', 'Allocation updated successfully.');
    }

    public function destroy(AcademicClass $academic_class, SubjectAllocation $subject): RedirectResponse
    {
        $this->authorize('delete', $subject);

        $subject->delete();

        return back()->with('success', 'Subject allocation removed.');
    }
}
