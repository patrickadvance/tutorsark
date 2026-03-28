<?php

namespace App\Modules\School\UserManagement\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Return school users for API consumption (search supported).
     */
    public function __invoke(Request $request): JsonResponse
    {
        $query = User::select('id', 'name', 'email');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Optional: exclude users who already have a staff profile
        if ($request->boolean('exclude_staff')) {
            $query->whereDoesntHave('staffProfile');
        }

        // Optional: exclude users who already have a student profile
        if ($request->boolean('exclude_students')) {
            $query->whereDoesntHave('studentProfile');
        }

        // Optional: exclude users already enrolled in any class of a given session
        if ($request->filled('exclude_enrolled_in_session')) {
            $sessionId = $request->integer('exclude_enrolled_in_session');
            $enrolledIds = AcademicStudent::whereNull('deleted_at')
                ->whereHas('academicClass', fn ($q) => $q->where('academic_session_id', $sessionId))
                ->pluck('user_id');
            $query->whereNotIn('id', $enrolledIds);
        }

        // Optional: exclude specific user IDs
        if ($request->filled('exclude_ids')) {
            $query->whereNotIn('id', array_map('intval', (array) $request->input('exclude_ids')));
        }

        // Optional: filter to users that have a specific relation (allowlist only)
        $allowedRelations = ['staffProfile', 'studentProfile'];
        if ($request->filled('has_relation') && in_array($request->has_relation, $allowedRelations, true)) {
            $query->whereHas($request->has_relation);
        }

        $users = $query->latest()
            ->orderBy('name')
            ->limit(50)
            ->get();

        return response()->json($users);
    }
}
