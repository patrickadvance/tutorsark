<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Inertia\Inertia;
use Inertia\Response;

class AcademicClassStudentsController extends Controller
{
    use AuthorizesRequests;

    public function index(AcademicClass $academicClass): Response
    {
        $this->authorize('viewAny', AcademicStudent::class);

        $academicClass->load(['session']);

        $enrollments = AcademicStudent::where('academic_class_id', $academicClass->id)
            ->with('user', 'idCard')
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AcademicStudent $e) => [
                'uuid'        => $e->uuid,
                'status'      => $e->status->value,
                'enrolled_at' => $e->enrolled_at?->toDateString(),
                'user'        => $e->user ? [
                    'id'    => $e->user->id,
                    'name'  => $e->user->name,
                    'email' => $e->user->email,
                ] : null,
                'id_card' => $e->idCard ? [
                    'uuid'         => $e->idCard->uuid,
                    'card_number'  => $e->idCard->card_number,
                    'is_active'    => $e->idCard->is_active,
                    'download_url' => '/id-card-management/id-cards/' . $e->idCard->uuid . '/download',
                ] : null,
            ]);

        return Inertia::render('school/modules/class-management/academic-classes/students/Index', [
            'academicClass' => [
                'id'      => $academicClass->id,
                'uuid'    => $academicClass->uuid,
                'name'    => $academicClass->name,
                'session' => $academicClass->session ? [
                    'id'   => $academicClass->session->id,
                    'uuid' => $academicClass->session->uuid,
                    'name' => $academicClass->session->name,
                ] : null,
            ],
            'enrollments'       => $enrollments,
            'enrollmentStatuses' => EnrollmentStatus::options(),
        ]);
    }
}
