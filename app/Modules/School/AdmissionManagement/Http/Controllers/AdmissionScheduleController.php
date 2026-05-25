<?php

namespace App\Modules\School\AdmissionManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\School;
use App\Modules\School\AdmissionManagement\Enums\ApplicationStatus;
use App\Modules\School\AdmissionManagement\Http\Requests\StoreAdmissionScheduleRequest;
use App\Modules\School\AdmissionManagement\Models\AdmissionSchedule;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdmissionScheduleController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', AdmissionSchedule::class);

        $query = AdmissionSchedule::with('academicSession')
            ->withCount('applications');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $schedules = $query->orderByDesc('opens_at')->paginate(15)->withQueryString();

        return Inertia::render('school/modules/admission-management/schedules/Index', [
            'schedules' => $schedules,
            'filters'   => $request->only(['search', 'status']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', AdmissionSchedule::class);

        return Inertia::render('school/modules/admission-management/schedules/Form', [
            'sessions'     => AcademicSession::orderByDesc('year')->get(['id', 'name', 'year']),
            'bankAccounts' => BankAccount::query()->where('owner_type', MorphAlias::School->value)
                ->where('owner_id', tenancy()->tenant->getKey())
                ->where('is_active', true)
                ->get(['id', 'bank_name', 'account_name', 'account_number']),
        ]);
    }

    public function edit(AdmissionSchedule $schedule): Response
    {
        $this->authorize('update', $schedule);

        $schedule->load('academicSession', 'bankAccount');

        return Inertia::render('school/modules/admission-management/schedules/Form', [
            'schedule'     => $schedule,
            'sessions'     => AcademicSession::orderByDesc('year')->get(['id', 'name', 'year']),
            'bankAccounts' => BankAccount::query()->where('owner_type', MorphAlias::School->value)
                ->where('owner_id', tenancy()->tenant->getKey())
                ->where('is_active', true)
                ->get(['id', 'bank_name', 'account_name', 'account_number']),
        ]);
    }

    public function show(Request $request, AdmissionSchedule $schedule): Response
    {
        $this->authorize('view', $schedule);

        $schedule->load('academicSession', 'bankAccount');

        // Per-status application counts for the breakdown section.
        $statusCounts = $schedule->applications()
            ->selectRaw('status, count(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        $applicationsQuery = $schedule->applications()
            ->with(['schoolClass']);

        if ($request->filled('search')) {
            $search = $request->search;
            $applicationsQuery->where(fn ($q) =>
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name',  'like', "%{$search}%")
                  ->orWhere('email',       'like', "%{$search}%")
                  ->orWhere('reference_code', 'like', "%{$search}%")
            );
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $applicationsQuery->where('status', $request->status);
        }

        $applications = $applicationsQuery
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('school/modules/admission-management/schedules/Show', [
            'schedule'     => $schedule,
            'applications' => $applications,
            'statusCounts' => $statusCounts,
            'statuses'     => ApplicationStatus::options(),
            'applyUrl'     => route('school.admission-management.schedules.apply', $schedule->slug),
            'filters'      => $request->only(['search', 'status']),
        ]);
    }

    public function store(StoreAdmissionScheduleRequest $request): RedirectResponse
    {
        $this->authorize('create', AdmissionSchedule::class);

        $schedule = AdmissionSchedule::create($request->validated());

        return redirect()
            ->route('school.admission-management.schedules.show', $schedule)
            ->with('success', 'Admission schedule created.');
    }

    public function update(StoreAdmissionScheduleRequest $request, AdmissionSchedule $schedule): RedirectResponse
    {
        $this->authorize('update', $schedule);

        $schedule->update($request->validated());

        return redirect()
            ->route('school.admission-management.schedules.show', $schedule)
            ->with('success', 'Admission schedule updated.');
    }

    public function destroy(AdmissionSchedule $schedule): RedirectResponse
    {
        $this->authorize('delete', $schedule);

        $schedule->delete();

        return redirect()
            ->route('school.admission-management.schedules.index')
            ->with('success', 'Admission schedule deleted.');
    }

    public function toggleActive(AdmissionSchedule $schedule): RedirectResponse
    {
        $this->authorize('update', $schedule);

        $schedule->update(['is_active' => ! $schedule->is_active]);

        $label = $schedule->is_active ? 'activated' : 'deactivated';

        return redirect()->back()->with('success', "Schedule {$label}.");
    }
}
