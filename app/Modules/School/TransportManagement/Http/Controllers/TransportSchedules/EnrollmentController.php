<?php

namespace App\Modules\School\TransportManagement\Http\Controllers\TransportSchedules;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Modules\School\TransportManagement\Actions\CreateTransportEnrollment;
use App\Modules\School\TransportManagement\Actions\UpdateTransportEnrollment;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Http\Requests\StoreTransportEnrollmentRequest;
use App\Modules\School\TransportManagement\Http\Requests\UpdateTransportEnrollmentRequest;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Permissions\TransportEnrollmentPermissions;
use App\Notifications\TransportEnrollmentStatusChangedNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    use AuthorizesRequests;

    public function index(TransportSchedule $transport_schedule): Response
    {
        $this->authorize('viewAny', TransportEnrollment::class);

        $transport_schedule->load([
            'academicSession:id,uuid,name',
            'term:id,uuid,name',
            'transportRoute:id,name,code',
            'vehicle:id,name,seat_capacity',
            'prices',
        ]);

        $enrollments = TransportEnrollment::with([
                'user:id,name,email',
                'invoiceItem.invoice:id,uuid,status',
            ])
            ->where('transport_schedule_id', $transport_schedule->id)
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        // Users eligible for enrollment (students + staff with active profiles)
        $studentUserIds = StudentProfile::where('is_active', true)
            ->pluck('user_id');

        $staffUserIds = StaffProfile::where('is_active', true)
            ->pluck('user_id');

        $eligibleUserIds = $studentUserIds->merge($staffUserIds)->unique()->values();

        // Already enrolled user IDs for this schedule (any type)
        $enrolledUserIds = TransportEnrollment::where('transport_schedule_id', $transport_schedule->id)
            ->pluck('user_id');

        $users = User::query()->whereKey($eligibleUserIds)
            ->with(['addresses' => fn ($q) => $q->select('id', 'user_id', 'label', 'address', 'city', 'state', 'is_primary')])
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get()
            ->map(fn ($u) => [
                'id'          => $u->id,
                'name'        => $u->name,
                'email'       => $u->email,
                'is_enrolled' => $enrolledUserIds->contains($u->id),
                'addresses'   => $u->addresses->values(),
            ]);

        $enrolledCount = TransportEnrollment::where('transport_schedule_id', $transport_schedule->id)
            ->whereNotIn('status', [TransportEnrollmentStatus::CANCELLED->value])
            ->count();

        return Inertia::render('school/modules/transport-management/transport-schedules/enrollments/Index', [
            'schedule'           => $transport_schedule,
            'enrollments'        => $enrollments,
            'users'              => $users,
            'scheduleTypes'      => ScheduleType::options(),
            'enrollmentStatuses' => TransportEnrollmentStatus::options(),
            'enrolledCount'      => $enrolledCount,
            'capacity'           => $transport_schedule->vehicle?->seat_capacity ?? 0,
            'canCreate'          => request()->user()->can(TransportEnrollmentPermissions::CREATE_TRANSPORT_ENROLLMENTS->value),
            'canEdit'            => request()->user()->can(TransportEnrollmentPermissions::EDIT_TRANSPORT_ENROLLMENTS->value),
            'canChangeStatus'    => request()->user()->can(TransportEnrollmentPermissions::EDIT_TRANSPORT_ENROLLMENTS->value),
        ]);
    }

    public function show(
        TransportEnrollment $enrollment,
    ): Response {
        $this->authorize('view', $enrollment);

        $enrollment->load([
            'schedule' => fn ($q) => $q->with([
                'academicSession:id,uuid,name',
                'term:id,uuid,name',
                'transportRoute:id,name,code',
            ]),
            'user' => fn ($q) => $q->with(['addresses' => fn ($q) => $q->select(
                'id', 'user_id', 'label', 'address', 'city', 'state', 'country',
                'postal_code', 'latitude', 'longitude', 'is_primary',
            )]),
            'invoiceItem.invoice:id,uuid,status,total,due_date',
        ]);

        $transport_schedule = $enrollment->schedule;

        return Inertia::render('school/modules/transport-management/transport-schedules/enrollments/Show', [
            'schedule'           => $transport_schedule,
            'enrollment'         => $enrollment,
            'scheduleTypes'      => ScheduleType::options(),
            'enrollmentStatuses' => TransportEnrollmentStatus::options(),
            'canEdit'            => request()->user()->can(TransportEnrollmentPermissions::EDIT_TRANSPORT_ENROLLMENTS->value),
        ]);
    }

    public function store(
        StoreTransportEnrollmentRequest $request,
        TransportSchedule $transport_schedule,
        CreateTransportEnrollment $action,
    ): RedirectResponse {
        $this->authorize('create', TransportEnrollment::class);

        $transport_schedule->load('prices');

        try {
            $action->handle($transport_schedule, $request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['user_id' => 'This person is already enrolled in this schedule for the selected type.']);
        }

        return back()->with('success', 'Enrollment created successfully.');
    }

    public function update(
        UpdateTransportEnrollmentRequest $request,
        TransportSchedule $transport_schedule,
        TransportEnrollment $enrollment,
        UpdateTransportEnrollment $action,
    ): RedirectResponse {
        $this->authorize('update', $enrollment);

        $action->handle($enrollment, $request->validated());

        return back()->with('success', 'Enrollment updated successfully.');
    }

    public function changeStatus(
        Request $request,
        TransportSchedule $transport_schedule,
        TransportEnrollment $enrollment,
    ): RedirectResponse {
        $this->authorize('update', $enrollment);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TransportEnrollmentStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $enrollment->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        // Notify the enrolled user
        $enrollment->load('user');
        if ($enrollment->user) {
            $enrollment->user->notify(
                new TransportEnrollmentStatusChangedNotification($enrollment)
            );
        }

        return back()->with('success', 'Enrollment status updated.');
    }
}
