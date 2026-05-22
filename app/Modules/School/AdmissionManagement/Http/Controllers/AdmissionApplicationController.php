<?php

namespace App\Modules\School\AdmissionManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Actions\Documents\UploadDocument;
use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Models\DocumentRequirement;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Modules\School\AdmissionManagement\Actions\CreateAdmissionApplication;
use App\Modules\School\AdmissionManagement\Enums\ApplicationStatus;
use App\Modules\School\AdmissionManagement\Http\Requests\StoreAdmissionApplicationRequest;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use App\Modules\School\AdmissionManagement\Models\AdmissionSchedule;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Enums\Gender;
use App\Enums\GuardianRelationship;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdmissionApplicationController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', AdmissionApplication::class);

        $query = AdmissionApplication::with(['academicSession', 'schoolClass', 'submittedBy']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('reference_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('gender') && $request->gender !== 'all') {
            $query->where('gender', $request->gender);
        }

        if ($request->filled('session') && $request->input('session') !== 'all') {
            $query->where('academic_session_id', $request->input('session'));
        }

        $sortField     = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $applications = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/admission-management/applications/Index', [
            'applications'        => $applications,
            'statuses'            => ApplicationStatus::options(),
            'genders'             => Gender::options(),
            'sessions'            => AcademicSession::orderByDesc('year')->get(['id', 'name', 'year']),
            'filters'             => $request->only(['search', 'status', 'gender', 'session', 'sort', 'direction']),
        ]);
    }

    /**
     * Handle public admission form submission (no auth required).
     * Legacy route — kept for backward compat but redirects to schedule-based flow.
     */
    public function store(StoreAdmissionApplicationRequest $request, CreateAdmissionApplication $action, UploadDocument $uploadDocument): RedirectResponse
    {
        $validated               = $request->validated();
        $validated['status']     = ApplicationStatus::PENDING->value;
        $validated['status_by']  = null;
        $validated['status_at']  = now();
        $validated['submitted_by'] = null;
        $validated['submitted_at'] = now();

        $documentFiles = $validated['document_files'] ?? null;
        unset($validated['document_files']);

        $application = $action->handle($validated);

        if ($documentFiles) {
            foreach ($documentFiles as $requirementUuid => $files) {
                $requirement = DocumentRequirement::whereUuid($requirementUuid)->first();
                $fileArray   = is_array($files) ? $files : [$files];
                foreach ($fileArray as $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $uploadDocument->handle($application, $file, [
                            'document_requirement_id' => $requirement?->id,
                            'category'   => $requirement?->category?->value ?? \App\Enums\DocumentCategory::GENERAL->value,
                            'visibility' => \App\Enums\DocumentVisibility::PRIVATE->value,
                        ]);
                    }
                }
            }
        }

        return redirect()->route('school.admission-management.applications.apply')
            ->with('success', 'Your application has been submitted successfully!')
            ->with('reference_code', $application->reference_code);
    }

    public function show(AdmissionApplication $application): Response
    {
        $this->authorize('view', $application);

        $application->load([
            'academicSession', 'schoolClass', 'submittedBy', 'studentProfile',
            'statusChangedBy', 'reviews.reviewer', 'admission',
            'documents.requirement', 'documents.uploader',
        ]);

        $academicClasses = AcademicClass::with('classRoom')
            ->where('academic_session_id', $application->academic_session_id)
            ->whereHas('arm', fn ($q) => $q->where('school_class_id', $application->class_id))
            ->orderBy('name')->get()
            ->map(fn (AcademicClass $cls) => [
                'id'             => $cls->id,
                'name'           => $cls->name,
                'capacity'       => $cls->classRoom?->capacity ?? 0,
                'enrolled_count' => \App\Modules\School\StudentManagement\Models\AcademicStudent::where('academic_class_id', $cls->id)
                    ->where('status', 'enrolled')
                    ->count(),
            ]);

        return Inertia::render('school/modules/admission-management/applications/Show', [
            'application'           => $application,
            'statuses'              => ApplicationStatus::options(),
            'genders'               => Gender::options(),
            'guardianRelationships' => GuardianRelationship::options(),
            'academicClasses'       => $academicClasses,
            'requirements'          => DocumentRequirement::forModel(MorphAlias::AdmissionApplication->value)
                ->active()->orderBy('sort_order', 'asc')->orderBy('name', 'asc')
                ->get(['id', 'uuid', 'name', 'description', 'category', 'is_required', 'allow_multiple', 'accepted_types', 'max_size_kb']),
            'documentableType'      => MorphAlias::AdmissionApplication->value,
        ]);
    }

    public function changeStatus(Request $request, AdmissionApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);

        if ($application->status === ApplicationStatus::APPROVED) {
            return redirect()->back()->with('error', 'The status of an accepted application cannot be changed.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $application->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Application status updated successfully.');
    }

    public function storeReview(Request $request, AdmissionApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);

        $request->validate([
            'rating'  => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $application->reviews()->create([
            'rating'      => $request->rating,
            'message'     => $request->message,
            'reviewer_id' => Auth::id(),
        ]);

        if ($application->status === ApplicationStatus::PENDING) {
            $application->changeStatus(ApplicationStatus::IN_REVIEW, Auth::user(), 'Status automatically updated when the first review was added.');
        }

        return back()->with('success', 'Review added successfully.');
    }

    /**
     * Public schedule directory — list all open admission schedules.
     */
    public function directory(): Response
    {
        $schedules = AdmissionSchedule::with('academicSession')
            ->where('is_active', true)
            ->where('opens_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>=', now()))
            ->orderBy('opens_at')
            ->get()
            ->map(fn (AdmissionSchedule $s) => [
                'uuid'            => $s->uuid,
                'name'            => $s->name,
                'slug'            => $s->slug,
                'description'     => $s->description,
                'session'         => $s->academicSession?->name,
                'opens_at'        => $s->opens_at,
                'closes_at'       => $s->closes_at,
                'capacity'        => $s->capacity,
                'application_fee' => $s->application_fee,
                'is_open'         => $s->isOpen(),
                'remaining'       => $s->remainingCapacity(),
                'apply_url'       => route('school.admission-management.schedules.apply', $s->slug),
            ]);

        return Inertia::render('school/modules/admission-management/applications/Directory', [
            'schedules' => $schedules,
        ]);
    }

    /**
     * Public admission application form — no auth required.
     * Updated to redirect to directory; legacy {slug}-less form is deprecated.
     */
    public function apply(): Response
    {
        return Inertia::render('school/modules/admission-management/applications/Directory', [
            'schedules' => [],
        ]);
    }

    /**
     * Show public form for a specific admission schedule.
     */
    public function applyToSchedule(string $slug): Response|RedirectResponse
    {
        /** @var AdmissionSchedule $schedule */
        $schedule = AdmissionSchedule::where('slug', $slug)->firstOrFail();

        if (! $schedule->isOpen()) {
            return redirect()
                ->route('school.admission-management.applications.directory')
                ->with('error', 'This admission schedule is currently closed.');
        }

        $schedule->load('academicSession', 'bankAccount');

        return Inertia::render('school/modules/admission-management/applications/Apply', [
            'schedule'              => [
                'uuid'                    => $schedule->uuid,
                'name'                    => $schedule->name,
                'slug'                    => $schedule->slug,
                'description'             => $schedule->description,
                'session'                 => $schedule->academicSession?->name,
                'academic_session_id'     => $schedule->academic_session_id,
                'opens_at'                => $schedule->opens_at,
                'closes_at'               => $schedule->closes_at,
                'application_fee'         => $schedule->application_fee,
                'fee_payment_instructions' => $schedule->fee_payment_instructions,
                'bank_account'            => $schedule->bankAccount ? [
                    'bank_name'      => $schedule->bankAccount->bank_name,
                    'account_name'   => $schedule->bankAccount->account_name,
                    'account_number' => $schedule->bankAccount->account_number,
                ] : null,
            ],
            'submitUrl'             => route('school.admission-management.schedules.submit', $slug),
            'genders'               => Gender::options(),
            'guardianRelationships' => GuardianRelationship::options(),
            'academicSessions'      => AcademicSession::orderByDesc('year')->get(['id', 'name', 'year']),
            'schoolClasses'         => SchoolClass::orderBy('level')->get(['id', 'name', 'code']),
            'requirements'          => DocumentRequirement::forModel(MorphAlias::AdmissionApplication->value)
                ->active()->orderBy('sort_order', 'asc')->orderBy('name', 'asc')
                ->get(['uuid', 'name', 'description', 'category', 'is_required', 'allow_multiple', 'accepted_types', 'max_size_kb']),
        ]);
    }

    /**
     * Submit an application for a specific schedule.
     */
    public function storeForSchedule(StoreAdmissionApplicationRequest $request, CreateAdmissionApplication $action, UploadDocument $uploadDocument, string $slug): RedirectResponse
    {
        /** @var AdmissionSchedule $schedule */
        $schedule = AdmissionSchedule::where('slug', $slug)->firstOrFail();

        if (! $schedule->isOpen()) {
            return redirect()
                ->route('school.admission-management.applications.directory')
                ->with('error', 'This admission schedule is currently closed.');
        }

        $validated = $request->validated();
        $validated['admission_schedule_id'] = $schedule->id;
        $validated['academic_session_id']   = $validated['academic_session_id'] ?? $schedule->academic_session_id;
        $validated['status']                = $schedule->hasApplicationFee()
            ? ApplicationStatus::AWAITING_PAYMENT->value
            : ApplicationStatus::PENDING->value;
        $validated['status_by']             = null;
        $validated['status_at']             = now();
        $validated['submitted_by']          = null;
        $validated['submitted_at']          = now();

        $documentFiles = $validated['document_files'] ?? null;
        unset($validated['document_files']);

        $application = $action->handle($validated);

        if ($documentFiles) {
            foreach ($documentFiles as $requirementUuid => $files) {
                $requirement = DocumentRequirement::whereUuid($requirementUuid)->first();
                $fileArray   = is_array($files) ? $files : [$files];
                foreach ($fileArray as $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                        $uploadDocument->handle($application, $file, [
                            'document_requirement_id' => $requirement?->id,
                            'category'   => $requirement?->category?->value ?? \App\Enums\DocumentCategory::GENERAL->value,
                            'visibility' => \App\Enums\DocumentVisibility::PRIVATE->value,
                        ]);
                    }
                }
            }
        }

        if ($schedule->hasApplicationFee()) {
            return redirect()
                ->route('school.admission-management.applications.pay', $application->reference_code)
                ->with('success', 'Application submitted! Please complete your payment to proceed.')
                ->with('reference_code', $application->reference_code);
        }

        return redirect()
            ->route('school.admission-management.applications.track')
            ->with('success', 'Your application has been submitted successfully!')
            ->with('reference_code', $application->reference_code);
    }

    /**
     * Public payment submission form for an admission application.
     */
    public function paymentForm(string $reference): Response|RedirectResponse
    {
        $application = AdmissionApplication::where('reference_code', $reference)
            ->with('admissionSchedule.bankAccount')
            ->firstOrFail();

        if ($application->status !== ApplicationStatus::AWAITING_PAYMENT) {
            return redirect()
                ->route('school.admission-management.applications.track', ['reference_code' => $reference])
                ->with('info', 'No payment is required at this stage.');
        }

        $schedule = $application->admissionSchedule;

        return Inertia::render('school/modules/admission-management/applications/Pay', [
            'application' => [
                'reference_code'  => $application->reference_code,
                'first_name'      => $application->first_name,
                'last_name'       => $application->last_name,
                'status'          => $application->status->value,
            ],
            'schedule' => $schedule ? [
                'name'                     => $schedule->name,
                'application_fee'          => $schedule->application_fee,
                'fee_payment_instructions' => $schedule->fee_payment_instructions,
                'bank_account'             => $schedule->bankAccount ? [
                    'bank_name'      => $schedule->bankAccount->bank_name,
                    'account_name'   => $schedule->bankAccount->account_name,
                    'account_number' => $schedule->bankAccount->account_number,
                ] : null,
            ] : null,
            'submitUrl'      => route('school.admission-management.applications.pay.store', $reference),
            'paymentMethods' => PaymentMethod::options(),
        ]);
    }

    /**
     * Submit payment reference for an admission application.
     */
    public function submitPayment(Request $request, string $reference): RedirectResponse
    {
        $application = AdmissionApplication::where('reference_code', $reference)
            ->with('admissionSchedule.bankAccount')
            ->firstOrFail();

        if ($application->status !== ApplicationStatus::AWAITING_PAYMENT) {
            return redirect()->back()->with('error', 'No payment is required for this application at this stage.');
        }

        if ($application->hasPendingPayment()) {
            return redirect()->back()->with('error', 'A payment submission is already pending review. Please wait for staff confirmation.');
        }

        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'max:100'],
            'channel'          => ['required', Rule::in(PaymentMethod::values())],
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        Payment::create([
            'school_id'        => tenancy()->tenant->getKey(),
            'payable_type'     => MorphAlias::AdmissionApplication->value,
            'payable_id'       => $application->id,
            'amount'           => $application->admissionSchedule?->application_fee ?? 0,
            'channel'          => $validated['channel'],
            'paid_at'          => now(),
            'reference_number' => $validated['reference_number'],
            'bank_account_id'  => $application->admissionSchedule?->bank_account_id,
            'notes'            => $validated['notes'] ?? null,
            'status'           => PaymentStatus::Pending->value,
            'status_at'        => now(),
        ]);

        return redirect()
            ->route('school.admission-management.applications.track', ['reference_code' => $reference])
            ->with('success', 'Payment reference submitted. You will be notified once confirmed.')
            ->with('reference_code', $reference);
    }

    public function trackIndex(Request $request): Response
    {
        $application   = null;
        $statusChanges = null;
        $notFound      = false;

        if ($request->filled('reference_code')) {
            $found = AdmissionApplication::where('reference_code', $request->input('reference_code'))
                ->with(['statusChanges'])
                ->first();

            if ($found) {
                $statusChanges = $found->statusChanges->map(fn ($change) => [
                    'from_status' => $change->from_status
                        ? ApplicationStatus::tryFrom($change->from_status)?->label() ?? $change->from_status
                        : null,
                    'to_status'   => ApplicationStatus::tryFrom($change->to_status)?->label() ?? $change->to_status,
                    'reason'      => $change->reason,
                    'changed_at'  => $change->changed_at,
                ]);

                $status      = ApplicationStatus::tryFrom($found->status->value ?? $found->status);
                $application = [
                    'reference_code'  => $found->reference_code,
                    'status'          => $found->status->value,
                    'status_label'    => $status?->label() ?? $found->status->value,
                    'status_variant'  => $status?->badgeVariant() ?? 'secondary',
                    'first_name'      => $found->first_name,
                    'last_name'       => $found->last_name,
                    'submitted_at'    => $found->submitted_at,
                ];
            } else {
                $notFound = true;
            }
        }

        return Inertia::render('school/modules/admission-management/applications/Track', [
            'application'   => $application,
            'statusChanges' => $statusChanges,
            'notFound'      => $notFound,
            'queriedCode'   => $request->input('reference_code', ''),
        ]);
    }
}
