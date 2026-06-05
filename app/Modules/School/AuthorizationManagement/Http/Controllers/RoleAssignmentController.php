<?php

namespace App\Modules\School\AuthorizationManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\RoleAssignment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleAssignmentController extends Controller
{
    /**
     * Display a listing of role assignments.
     */
    public function index(Request $request): Response
    {
        $query = RoleAssignment::with([
            'assignable',
            'role:id,name',
            'context',
            'assignedBy:id,name',
            'terminatedBy:id,name',
        ]);

        // Search by assignable name or role name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHasMorph('assignable', '*', fn ($aq) => $aq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('role', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
            });
        }

        // Filter by active state
        if ($request->filled('is_active') && $request->is_active !== 'all') {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        // Filter by role
        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role_id', $request->role);
        }

        // Sorting
        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $assignments = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/authorization-management/role-assignments/Index', [
            'assignments' => $assignments,
            'roles' => Role::orderBy('name', 'asc')->get(['id', 'name']),
            'filters' => $request->only(['search', 'is_active', 'role', 'sort', 'direction']),
        ]);
    }
}
