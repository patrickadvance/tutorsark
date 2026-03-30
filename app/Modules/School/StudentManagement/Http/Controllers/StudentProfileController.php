<?php

namespace App\Modules\School\StudentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\StudentManagement\Actions\CreateStudentProfile;
use App\Modules\School\StudentManagement\Actions\UpdateStudentProfile;
use App\Enums\Gender;
use App\Enums\GuardianRelationship;
use App\Modules\School\StudentManagement\Enums\StudentStandingStatus;
use App\Modules\School\StudentManagement\Http\Requests\StoreStudentProfileRequest;
use App\Modules\School\StudentManagement\Http\Requests\UpdateStudentProfileRequest;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Modules\School\StudentManagement\Notifications\StudentEnrolledNotification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentProfileController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', StudentProfile::class);

        $query = StudentProfile::with(['user', 'guardians']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('admission_number', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($uq) => $uq
                      ->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('gender') && $request->gender !== 'all') {
            $query->where('gender', $request->gender);
        }

        $sortField     = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $studentProfiles = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/student-management/students/Index', [
            'studentProfiles' => $studentProfiles,
            'statuses'        => StudentStandingStatus::options(),
            'genders'         => Gender::options(),
            'filters'         => $request->only(['search', 'status', 'gender', 'sort', 'direction']),
        ]);
    }

    public function store(StoreStudentProfileRequest $request, CreateStudentProfile $action): RedirectResponse
    {
        $this->authorize('create', StudentProfile::class);

        $validated = $request->validated();
        $validated['status']    = StudentStandingStatus::ACTIVE->value;
        $validated['status_by'] = Auth::id();
        $validated['status_at'] = now();

        $studentProfile = $action->handle($validated);
        $studentProfile->load('user');
        $studentProfile->user->notify(new StudentEnrolledNotification($studentProfile));

        return redirect()->back()->with('success', 'Student profile created successfully.');
    }

    public function show(StudentProfile $student): Response
    {
        $this->authorize('view', $student);

        $student->load(['user', 'guardians.guardian', 'statusChangedBy', 'academicStudents.academicClass', 'documents.requirement', 'documents.uploader']);

        $documentRequirements = \App\Models\DocumentRequirement::query()
            ->active()
            ->forModel(StudentProfile::class)
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('school/modules/student-management/students/Show', [
            'studentProfile'        => $student,
            'statuses'              => StudentStandingStatus::options(),
            'genders'               => Gender::options(),
            'guardianRelationships' => GuardianRelationship::options(),
            'documents'             => $student->documents,
            'documentRequirements'  => $documentRequirements,
        ]);
    }

    public function update(UpdateStudentProfileRequest $request, StudentProfile $student, UpdateStudentProfile $action): RedirectResponse
    {
        $this->authorize('update', $student);

        $action->handle($student, $request->validated());

        return redirect()->back()->with('success', 'Student profile updated successfully.');
    }

    public function changeStatus(Request $request, StudentProfile $student): RedirectResponse
    {
        $this->authorize('update', $student);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(StudentStandingStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $student->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Student status updated successfully.');
    }
}
