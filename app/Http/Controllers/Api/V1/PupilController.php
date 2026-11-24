<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EnrolPupilRequest;
use App\Http\Resources\V1\PupilResource;
use App\Modules\School\StudentManagement\Actions\EnrolStudent;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * Enrolment: pupils enrolled in academic classes.
 */
class PupilController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', AcademicStudent::class);

        $pupils = AcademicStudent::query()
            ->with(['user', 'academicClass'])
            ->when($request->query('class'), fn ($query, string $class) => $query->whereHas('academicClass', fn ($q) => $q->where('uuid', $class)))
            ->when($request->query('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->query('search'), fn ($query, string $search) => $query->whereHas('user', fn ($q) => $q->whereLike('name', "%{$search}%")))
            ->orderBy('id')
            ->paginate(min((int) $request->query('per_page', 25), 100));

        return PupilResource::collection($pupils);
    }

    public function show(AcademicStudent $pupil): PupilResource
    {
        Gate::authorize('view', $pupil);

        return PupilResource::make($pupil->load(['user', 'academicClass']));
    }

    public function store(EnrolPupilRequest $request, EnrolStudent $enrolStudent): JsonResponse
    {
        try {
            $pupil = $enrolStudent->handle([
                ...$request->enrolmentData(),
                'status' => EnrollmentStatus::ENROLLED->value,
                'status_by' => $request->user()->id,
                'status_at' => now(),
                'enrolled_by' => $request->user()->id,
                'enrolled_at' => $request->validated('enrolled_at') ?? now()->toDateString(),
            ]);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], JsonResponse::HTTP_CONFLICT);
        }

        return PupilResource::make($pupil->load(['user', 'academicClass']))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }
}
