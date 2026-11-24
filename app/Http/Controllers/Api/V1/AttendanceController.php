<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RecordAttendanceRequest;
use App\Http\Resources\V1\AttendanceResource;
use App\Modules\School\AttendanceManagement\Actions\UpsertAttendanceRecords;
use App\Modules\School\AttendanceManagement\Models\Attendance;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Class register: pupil attendance for an academic class on a given day.
 */
class AttendanceController extends Controller
{
    public function index(Request $request, AcademicClass $academicClass): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Attendance::class);

        $request->validate(['date' => ['sometimes', 'date']]);

        $records = Attendance::query()
            ->forClass($academicClass->id)
            ->where('attendable_type', MorphAlias::AcademicStudent->value)
            ->whereDate('date', $request->query('date', now()->toDateString()))
            ->orderBy('attendable_id')
            ->get();

        return AttendanceResource::collection($records);
    }

    public function store(RecordAttendanceRequest $request, AcademicClass $academicClass, UpsertAttendanceRecords $upsertAttendanceRecords): JsonResponse
    {
        $date = $request->validated('date');

        $upsertAttendanceRecords->handle(
            $request->attendanceRecords(),
            MorphAlias::AcademicStudent->value,
            MorphAlias::AcademicClass->value,
            $academicClass->id,
            $date,
        );

        $records = Attendance::query()
            ->forClass($academicClass->id)
            ->where('attendable_type', MorphAlias::AcademicStudent->value)
            ->whereDate('date', $date)
            ->whereIn('attendable_id', array_column($request->attendanceRecords(), 'attendable_id'))
            ->orderBy('attendable_id')
            ->get();

        return AttendanceResource::collection($records)->response()->setStatusCode(JsonResponse::HTTP_CREATED);
    }
}
