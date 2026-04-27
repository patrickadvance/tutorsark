<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\AdmissionManagement\Models\Admission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns the 10 most recent admissions, optionally filtered by ?session_id=.
 * Each row includes the student name, class, admission number, status, and date.
 *
 * Gate: admissions.view
 */
class RecentAdmissionsWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(
            ! $request->user()->can('admissions.view'),
            403,
        );

        $query = Admission::with([
            'studentProfile:id,user_id,first_name,last_name',
            'schoolClass:id,name',
            'academicSession:id,name',
        ]);

        if ($sessionId = $request->query('session_id')) {
            $query->where('academic_session_id', $sessionId);
        }

        $admissions = $query
            ->latest()
            ->take(10)
            ->get(['id', 'admission_number', 'status', 'admitted_at', 'academic_session_id',
                   'student_profile_id', 'class_id'])
            ->map(fn ($a) => [
                'admission_number' => $a->admission_number,
                'student_name'     => $a->studentProfile
                    ? trim($a->studentProfile->first_name . ' ' . $a->studentProfile->last_name)
                    : '—',
                'class'            => $a->schoolClass?->name ?? '—',
                'session'          => $a->academicSession?->name ?? '—',
                'status'           => $a->status?->value,
                'status_label'     => $a->status?->label(),
                'admitted_at'      => $a->admitted_at?->toDateString(),
            ]);

        return response()->json(['admissions' => $admissions]);
    }
}
