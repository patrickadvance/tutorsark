<?php

namespace App\Modules\School\TransportManagement\Http\Controllers\TransportSchedules;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use App\Modules\School\TransportManagement\Actions\CreateTransportEnrollment;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Http\Requests\StoreTransportEnrollmentRequest;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Permissions\TransportEnrollmentPermissions;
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
            'vehicle:id,name',
            'prices',
        ]);

        $enrollments = TransportEnrollment::with([
                'user:id,name,email',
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

        return Inertia::render('school/modules/transport-management/transport-schedules/enrollments/Index', [
            'schedule'      => $transport_schedule,
            'enrollments'   => $enrollments,
            'users'         => $users,
            'scheduleTypes' => ScheduleType::options(),
            'canCreate'         => request()->user()->can(TransportEnrollmentPermissions::CREATE_TRANSPORT_ENROLLMENTS->value),
            'canChangeStatus'   => request()->user()->can(TransportEnrollmentPermissions::DELETE_TRANSPORT_ENROLLMENTS->value),
            'enrollmentStatuses' => TransportEnrollmentStatus::options(),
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

    public function changeStatus(
        Request $request,
        TransportSchedule $transport_schedule,
        TransportEnrollment $enrollment,
    ): RedirectResponse {
        $this->authorize('delete', $enrollment); // reuse delete permission for status changes

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TransportEnrollmentStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $enrollment->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return back()->with('success', 'Enrollment status updated.');
    }
}
