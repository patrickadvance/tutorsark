<?php

namespace App\Modules\School\AdmissionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\AdmissionManagement\Actions\CreateAdmission;
use App\Modules\School\AdmissionManagement\Enums\AdmissionStatus;
use App\Modules\School\AdmissionManagement\Enums\ApplicationStatus;
use App\Modules\School\AdmissionManagement\Http\Requests\StoreAdmissionRequest;
use App\Modules\School\AdmissionManagement\Models\Admission;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Notifications\AdmissionOfferedNotification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class AdmissionController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Admission::class);

        $query = Admission::with(['admissionApplication', 'schoolClass', 'academicSession', 'studentProfile', 'admittedBy']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('admissionApplication', function ($q) use ($search) {
                    $q->whereLike('first_name', "%{$search}%")
                        ->orWhereLike('last_name', "%{$search}%")
                        ->orWhereLike('reference_code', "%{$search}%");
                })->orWhereLike('admission_number', "%{$search}%");
            });
        }

        if ($request->filled('session') && $request->input('session') !== 'all') {
            $query->where('academic_session_id', $request->input('session'));
        }

        if ($request->filled('class') && $request->class !== 'all') {
            $query->where('class_id', $request->class);
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        $sortField = $request->get('sort', 'admitted_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $admissions = $query->paginate(15)->withQueryString();
        $sessions = AcademicSession::orderByDesc('created_at')->get(['id', 'code', 'name']);
        $classes = SchoolClass::orderBy('name')->get(['id', 'name', 'code']);

        return Inertia::render('school/modules/admission-management/admissions/Index', [
            'admissions' => $admissions,
            'sessions' => $sessions,
            'classes' => $classes,
            'admissionStatuses' => AdmissionStatus::options(),
            'filters' => $request->only(['search', 'session', 'class', 'status', 'sort', 'direction']),
        ]);
    }

    public function show(Admission $admission): Response
    {
        $this->authorize('view', $admission);

        $admission->load(['admissionApplication', 'schoolClass', 'academicClass', 'academicSession', 'studentProfile', 'admittedBy']);

        return Inertia::render('school/modules/admission-management/admissions/Show', [
            'admission' => $admission,
            'admissionStatuses' => AdmissionStatus::options(),
        ]);
    }

    public function store(StoreAdmissionRequest $request, AdmissionApplication $application, CreateAdmission $action): RedirectResponse
    {
        $this->authorize('create', Admission::class);

        if ($application->admission()->exists()) {
            return redirect()->back()->with('error', 'This application already has an admission record.');
        }

        if ($application->reviews()->count() === 0) {
            return redirect()->back()->with('error', 'The application must have at least one review before offering admission.');
        }

        $application->load(['schoolClass', 'academicSession']);

        $admission = DB::transaction(function () use ($application, $request, $action) {
            $adm = $action->handle($application, $request->validated());
            $application->changeStatus(ApplicationStatus::APPROVED, Auth::user(), 'Admission offered.');

            return $adm;
        });

        if ($application->email) {
            Notification::route('mail', $application->email)
                ->notify(new AdmissionOfferedNotification($application, $admission, tenant()));
        }

        return redirect()
            ->route('school.admission-management.admissions.show', $admission)
            ->with('success', 'Admission offered successfully. A notification email has been sent to the applicant.');
    }
}
