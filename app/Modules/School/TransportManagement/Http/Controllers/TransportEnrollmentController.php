<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Models\TransportEnrollment;
use App\Modules\School\TransportManagement\Permissions\TransportEnrollmentPermissions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransportEnrollmentController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', TransportEnrollment::class);

        $query = TransportEnrollment::with([
            'user:id,name,email',
            'schedule:id,uuid,transport_route_id,term_id,vehicle_id',
            'schedule.transportRoute:id,name,code',
            'schedule.term:id,name',
            'schedule.vehicle:id,name',
        ]);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(fn ($q) =>
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
            );
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('schedule_type') && $request->schedule_type !== 'all') {
            $query->where('schedule_type', $request->schedule_type);
        }

        $enrollments = $query
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('school/modules/transport-management/transport-enrollments/Index', [
            'enrollments'        => $enrollments,
            'scheduleTypes'      => ScheduleType::options(),
            'enrollmentStatuses' => TransportEnrollmentStatus::options(),
            'canChangeStatus'    => request()->user()->can(TransportEnrollmentPermissions::DELETE_TRANSPORT_ENROLLMENTS->value),
            'filters'            => $request->only(['search', 'status', 'schedule_type']),
        ]);
    }
}
