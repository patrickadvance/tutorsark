<?php

namespace App\Modules\School\StudentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\StudentManagement\Actions\EnrolStudent;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Http\Requests\StoreAcademicStudentRequest;
use App\Modules\School\StudentManagement\Http\Requests\UpdateAcademicStudentRequest;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicStudentController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreAcademicStudentRequest $request, EnrolStudent $action): RedirectResponse
    {
        $this->authorize('create', AcademicStudent::class);

        $validated                 = $request->validated();
        $validated['status']       = EnrollmentStatus::ENROLLED->value;
        $validated['status_by']    = Auth::id();
        $validated['status_at']    = now();
        $validated['enrolled_by']  = Auth::id();
        $validated['enrolled_at']  = $validated['enrolled_at'] ?? now()->toDateString();

        $action->handle($validated);

        return redirect()->back()->with('success', 'Student enrolled successfully.');
    }

    public function show(AcademicStudent $academicStudent): Response
    {
        $this->authorize('view', $academicStudent);

        $academicStudent->load(['user', 'academicClass', 'enrolledBy', 'statusChangedBy']);

        return Inertia::render('school/modules/student-management/academic-students/Show', [
            'enrollment' => $academicStudent,
            'statuses'   => EnrollmentStatus::options(),
        ]);
    }

    public function update(UpdateAcademicStudentRequest $request, AcademicStudent $academicStudent): RedirectResponse
    {
        $this->authorize('update', $academicStudent);

        $academicStudent->update($request->validated());

        return redirect()->back()->with('success', 'Enrollment updated successfully.');
    }

    public function changeStatus(Request $request, AcademicStudent $academicStudent): RedirectResponse
    {
        $this->authorize('update', $academicStudent);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(EnrollmentStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $academicStudent->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Enrollment status updated successfully.');
    }
}
