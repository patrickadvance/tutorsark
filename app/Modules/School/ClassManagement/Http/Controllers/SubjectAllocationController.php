<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\SubjectManagement\Actions\CreateSubjectAllocation;
use App\Modules\School\SubjectManagement\Actions\UpdateSubjectAllocation;
use App\Modules\School\SubjectManagement\Http\Requests\StoreSubjectAllocationRequest;
use App\Modules\School\SubjectManagement\Http\Requests\UpdateSubjectAllocationRequest;
use App\Modules\School\ResultManagement\Models\Score;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\SubjectManagement\Models\Textbook;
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

        return Inertia::render('school/modules/class-management/academic-classes/subjects/Index', [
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
                'subject' => ['uuid' => $a->subject->uuid, 'id' => $a->subject->id, 'name' => $a->subject->name, 'code' => $a->subject->code, 'type' => $a->subject->type],
                'teacher' => $a->teacher ? ['id' => $a->teacher->id, 'name' => $a->teacher->name] : null,
            ]),
            'availableSubjects' => $availableSubjects,
        ]);
    }

    public function show(AcademicClass $academic_class, SubjectAllocation $subject): Response
    {
        $this->authorize('view', $subject);

        $subject->load(['subject', 'teacher', 'academicClass.session']);

        $attachedTextbooks = $subject->textbooks()
            ->orderBy('title')
            ->get()
            ->map(fn (Textbook $t) => [
                'uuid'               => $t->uuid,
                'title'              => $t->title,
                'author'             => $t->author,
                'isbn'               => $t->isbn,
                'edition'            => $t->edition,
                'file_original_name' => $t->file_original_name,
                'external_url'       => $t->external_url,
                'is_active'          => $t->is_active,
            ]);

        $attachedIds = $subject->textbooks()->pluck('textbooks.id')->toArray();

        $availableTextbooks = Textbook::where('is_active', true)
            ->whereNotIn('id', $attachedIds)
            ->orderBy('title')
            ->get()
            ->map(fn (Textbook $t) => [
                'uuid'    => $t->uuid,
                'title'   => $t->title,
                'author'  => $t->author,
                'edition' => $t->edition,
            ]);

        return Inertia::render('school/modules/class-management/academic-classes/subjects/Show', [
            'academicClass' => [
                'uuid'    => $academic_class->uuid,
                'name'    => $academic_class->name,
                'session' => $academic_class->session
                    ? ['uuid' => $academic_class->session->uuid, 'name' => $academic_class->session->name]
                    : null,
            ],
            'allocation'         => [
                'uuid'    => $subject->uuid,
                'subject' => [
                    'uuid' => $subject->subject->uuid,
                    'name' => $subject->subject->name,
                    'code' => $subject->subject->code,
                    'type' => $subject->subject->type,
                ],
                'teacher' => $subject->teacher
                    ? ['id' => $subject->teacher->id, 'name' => $subject->teacher->name]
                    : null,
            ],
            'attachedTextbooks'   => $attachedTextbooks,
            'availableTextbooks'  => $availableTextbooks,
            'hasScores'           => Score::where('subject_id', $subject->subject_id)
                ->whereIn(
                    'academic_student_id',
                    AcademicStudent::where('academic_class_id', $academic_class->id)->select('id'),
                )
                ->exists(),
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

        $hasScores = Score::where('subject_id', $subject->subject_id)
            ->whereIn(
                'academic_student_id',
                AcademicStudent::where('academic_class_id', $academic_class->id)->select('id'),
            )
            ->exists();

        if ($hasScores) {
            return back()->with('error', 'This subject allocation cannot be removed because scores have already been recorded for it.');
        }

        $subject->delete();

        return back()->with('success', 'Subject allocation removed.');
    }
}
