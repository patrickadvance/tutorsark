<?php

namespace App\Modules\School\StaffManagement\Http\Controllers;

use App\Enums\RoleGrantMode;
use App\Enums\SchoolRole;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\LibraryManagement\Models\Library;
use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\RoleAssignment;
use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoleAssignmentController extends Controller
{
    /**
     * Context types and the appointable roles applicable to each.
     *
     * @var array<string, array{label: string, model: class-string<Model>|null, roles: array<int, SchoolRole>}>
     */
    private const CONTEXT_TYPES = [
        'department' => [
            'label' => 'Departments',
            'model' => Department::class,
            'roles' => [SchoolRole::HOD],
        ],
        'division' => [
            'label' => 'Divisions',
            'model' => Division::class,
            'roles' => [SchoolRole::DIVISION_HEAD],
        ],
        'academic_class' => [
            'label' => 'Classes',
            'model' => AcademicClass::class,
            'roles' => [SchoolRole::CLASS_TEACHER, SchoolRole::ASSISTANT_CLASS_TEACHER],
        ],
        'subject' => [
            'label' => 'Subjects',
            'model' => Subject::class,
            'roles' => [SchoolRole::SUBJECT_HEAD, SchoolRole::SUBJECT_TEACHER],
        ],
        'library' => [
            'label' => 'Library',
            'model' => Library::class,
            'roles' => [SchoolRole::LIBRARIAN],
        ],
        'school' => [
            'label' => 'School-wide',
            'model' => null,
            'roles' => [SchoolRole::BURSAR, SchoolRole::COUNSELOR, SchoolRole::SECRETARY],
        ],
    ];

    /**
     * Landing page: a card per context type with summary stats.
     */
    public function overview(): Response
    {
        $cards = [];

        foreach (self::CONTEXT_TYPES as $contextType => $config) {
            if ($contextType === 'school') {
                continue;
            }

            $roles = $config['roles'];
            $roleIds = Role::whereIn('name', array_map(fn (SchoolRole $r) => $r->value, $roles))->pluck('id');
            $singleRoleIds = Role::whereIn('name', array_map(fn (SchoolRole $r) => $r->value, array_filter($roles, fn (SchoolRole $r) => $r->isSingleHolder())))->pluck('id');

            $modelClass = $config['model'];
            $itemCount = $modelClass::count();
            $morphClass = (new $modelClass)->getMorphClass();
            $contextIds = $modelClass::query()->pluck('id');

            $activeCount = RoleAssignment::query()
                ->where('context_type', $morphClass)
                ->whereIn('context_id', $contextIds)
                ->active()
                ->whereIn('role_id', $roleIds)
                ->count();

            $filledSingleSlots = RoleAssignment::query()
                ->where('context_type', $morphClass)
                ->whereIn('context_id', $contextIds)
                ->active()
                ->whereIn('role_id', $singleRoleIds)
                ->select('context_id', 'role_id')
                ->distinct()
                ->get()
                ->count();

            $totalSingleSlots = $itemCount * $singleRoleIds->count();

            $cards[] = [
                'value' => $contextType,
                'label' => $config['label'],
                'item_count' => $itemCount,
                'active_assignments' => $activeCount,
                'vacant_roles' => max(0, $totalSingleSlots - $filledSingleSlots),
            ];
        }

        $schoolConfig = self::CONTEXT_TYPES['school'];
        $schoolRoles = $schoolConfig['roles'];
        $schoolRoleIds = Role::whereIn('name', array_map(fn (SchoolRole $r) => $r->value, $schoolRoles))->pluck('id', 'name');
        $tenant = tenant();

        $schoolAssignments = RoleAssignment::query()
            ->where('context_type', $tenant->getMorphClass())
            ->where('context_id', $tenant->getKey())
            ->active()
            ->whereIn('role_id', $schoolRoleIds)
            ->with('user:id,name')
            ->get();

        return Inertia::render('school/modules/staff-management/role-assignments/Overview', [
            'contextTypes' => $cards,
            'historyTab' => ['value' => 'history', 'label' => 'History', 'count' => RoleAssignment::count()],
            'schoolRoles' => $this->buildRoleData($schoolRoles, $schoolRoleIds, $schoolAssignments),
        ]);
    }

    /**
     * Display role assignments grouped by context, or the flat history log.
     */
    public function index(Request $request, string $contextType): Response
    {
        if ($contextType === 'history') {
            return $this->history($request);
        }

        $config = self::CONTEXT_TYPES[$contextType];
        $roles = $config['roles'];
        $roleIds = Role::whereIn('name', array_map(fn (SchoolRole $r) => $r->value, $roles))->pluck('id', 'name');

        $modelClass = $config['model'];
        $search = $request->input('search');

        if ($contextType === 'academic_class') {
            $query = AcademicClass::with(['arm.schoolClass', 'session:id,name'])->orderBy('id');

            if ($search) {
                $query->whereHas('arm', fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('schoolClass', fn ($sq) => $sq->where('name', 'like', "%{$search}%")));
            }

            $paginator = $query->paginate(15)->withQueryString();
        } else {
            $query = $modelClass::query()->select(['id', 'uuid', 'name'])->orderBy('name');

            if ($search) {
                $query->where('name', 'like', "%{$search}%");
            }

            $paginator = $query->paginate(15)->withQueryString();
        }

        $itemIds = $paginator->pluck('id');
        $morphClass = (new $modelClass)->getMorphClass();

        $assignments = RoleAssignment::query()
            ->where('context_type', $morphClass)
            ->whereIn('context_id', $itemIds)
            ->active()
            ->whereIn('role_id', $roleIds)
            ->with('user:id,name')
            ->get()
            ->groupBy('context_id');

        $items = $paginator->through(function (Model $model) use ($roles, $roleIds, $assignments, $contextType) {
            return [
                'id' => $model->id,
                'uuid' => $model->uuid,
                'name' => $this->itemName($contextType, $model),
                'roles' => $this->buildRoleData($roles, $roleIds, $assignments->get($model->id, collect())),
            ];
        });

        return Inertia::render('school/modules/staff-management/role-assignments/Index', [
            'contextType' => $contextType,
            'contextTypes' => $this->contextTypeTabs(),
            'items' => $items,
            'roleColumns' => $this->roleColumns($roles),
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Display the role assignments for a single context item.
     */
    public function show(string $contextType, string $item): Response
    {
        $config = self::CONTEXT_TYPES[$contextType];
        $roles = $config['roles'];
        $roleIds = Role::whereIn('name', array_map(fn (SchoolRole $r) => $r->value, $roles))->pluck('id', 'name');
        $modelClass = $config['model'];

        $model = $contextType === 'academic_class'
            ? AcademicClass::with(['arm.schoolClass', 'session:id,name'])->where('uuid', $item)->firstOrFail()
            : $modelClass::where('uuid', $item)->firstOrFail();

        $morphClass = $model->getMorphClass();

        $assignments = RoleAssignment::query()
            ->where('context_type', $morphClass)
            ->where('context_id', $model->id)
            ->active()
            ->whereIn('role_id', $roleIds)
            ->with('user:id,name')
            ->get();

        $history = RoleAssignment::query()
            ->where('context_type', $morphClass)
            ->where('context_id', $model->id)
            ->with(['user:id,name', 'role:id,name', 'assignedBy:id,name', 'terminatedBy:id,name'])
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('school/modules/staff-management/role-assignments/Show', [
            'contextType' => $contextType,
            'contextLabel' => $config['label'],
            'item' => [
                'id' => $model->id,
                'uuid' => $model->uuid,
                'name' => $this->itemName($contextType, $model),
                'roles' => $this->buildRoleData($roles, $roleIds, $assignments),
            ],
            'history' => $history,
        ]);
    }

    /**
     * Build a human-readable name for a context item.
     */
    private function itemName(string $contextType, Model $model): string
    {
        if ($contextType === 'academic_class') {
            return trim(
                ($model->arm?->schoolClass?->name ?? '').' '.
                ($model->arm?->name ?? '').
                ($model->session ? ' ('.$model->session->name.')' : '')
            );
        }

        return $model->name;
    }

    /**
     * @param  array<int, SchoolRole>  $roles
     * @return array<int, array{role: string, label: string, single: bool}>
     */
    private function roleColumns(array $roles): array
    {
        return array_map(fn (SchoolRole $r) => [
            'role' => $r->value,
            'label' => $r->label(),
            'single' => $r->isSingleHolder(),
        ], $roles);
    }

    /**
     * The flat role assignment history/audit log (formerly the only view).
     */
    private function history(Request $request): Response
    {
        $query = RoleAssignment::with([
            'user:id,name',
            'role:id,name',
            'context',
            'assignedBy:id,name',
            'terminatedBy:id,name',
        ]);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($aq) => $aq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('role', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('role') && $request->input('role') !== 'all') {
            $query->where('role_id', $request->input('role'));
        }

        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $assignments = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/staff-management/role-assignments/Index', [
            'contextType' => 'history',
            'contextTypes' => $this->contextTypeTabs(),
            'assignments' => $assignments,
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['search', 'status', 'role', 'sort', 'direction']),
        ]);
    }

    /**
     * Build the per-role holder/holders payload for a context item.
     *
     * @param  array<int, SchoolRole>  $roles
     * @param  Collection<string, int>  $roleIds
     * @param  Collection<int, RoleAssignment>  $assignments
     * @return array<int, array<string, mixed>>
     */
    private function buildRoleData(array $roles, Collection $roleIds, Collection $assignments): array
    {
        return array_values(array_map(function (SchoolRole $role) use ($roleIds, $assignments) {
            $roleId = $roleIds->get($role->value);
            $roleAssignments = $assignments->where('role_id', $roleId);

            if ($role->isSingleHolder()) {
                $assignment = $roleAssignments->sortByDesc('start_at')->first();

                return [
                    'role' => $role->value,
                    'label' => $role->label(),
                    'single' => true,
                    'holder' => $assignment ? [
                        'assignment_uuid' => $assignment->uuid,
                        'user' => ['id' => $assignment->user->id, 'name' => $assignment->user->name],
                    ] : null,
                ];
            }

            return [
                'role' => $role->value,
                'label' => $role->label(),
                'single' => false,
                'holders' => $roleAssignments->map(fn (RoleAssignment $a) => [
                    'assignment_uuid' => $a->uuid,
                    'user' => ['id' => $a->user->id, 'name' => $a->user->name],
                ])->values()->all(),
            ];
        }, $roles));
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function contextTypeTabs(): array
    {
        $tabs = [];

        foreach (self::CONTEXT_TYPES as $value => $config) {
            if ($value === 'school') {
                continue;
            }

            $tabs[] = ['value' => $value, 'label' => $config['label']];
        }

        $tabs[] = ['value' => 'history', 'label' => 'History'];

        return $tabs;
    }

    /**
     * Assign a user to a role within its natural context.
     *
     * Single-holder roles automatically replace any existing active holder.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', 'string', Rule::enum(SchoolRole::class)],
            'context_id' => ['nullable', 'string'],
        ]);

        $schoolRole = SchoolRole::from($validated['role']);

        if ($schoolRole->grantMode() !== RoleGrantMode::Appointment) {
            return back()->withErrors(['role' => 'This role cannot be assigned via appointment.']);
        }

        if ($schoolRole->contextType() !== 'school' && empty($validated['context_id'])) {
            return back()->withErrors(['context_id' => 'A context is required for this role.']);
        }

        /** @var User $user */
        $user = User::findOrFail($validated['user_id']);
        $context = $this->resolveContext($schoolRole, $validated['context_id'] ?? null);

        $message = $schoolRole->label().' assigned successfully.';

        DB::transaction(function () use ($schoolRole, $user, $context, &$message) {
            $resolvedRole = Role::findByName($schoolRole->value);

            $existing = RoleAssignment::active()
                ->forContext($context)
                ->where('role_id', $resolvedRole->id)
                ->with('user')
                ->get();

            if ($existing->contains('user_id', $user->id)) {
                $message = $schoolRole->label().' is already assigned to '.$user->name.'.';

                return;
            }

            if ($schoolRole->isSingleHolder()) {
                foreach ($existing as $assignment) {
                    $assignment->user->removeContextRole($schoolRole->value, $context);
                }

                if ($existing->isNotEmpty()) {
                    $message = "{$schoolRole->label()} reassigned from {$existing->first()->user->name} to {$user->name}.";
                }
            }

            $user->assignContextRole($schoolRole->value, $context);
        });

        return back()->with('success', $message);
    }

    /**
     * Revoke a role assignment.
     */
    public function destroy(Request $request, RoleAssignment $roleAssignment): RedirectResponse
    {
        if (! $roleAssignment->is_active) {
            return back()->withErrors(['assignment' => 'This assignment is already terminated.']);
        }

        /** @var User $user */
        $user = $roleAssignment->user;
        $role = $roleAssignment->role;
        $context = $roleAssignment->context;

        $user->removeContextRole($role, $context, reason: $request->input('reason'));

        return back()->with('success', 'Role revoked successfully.');
    }

    private function resolveContext(SchoolRole $role, ?string $contextId): Model
    {
        return match ($role->contextType()) {
            'department' => Department::where('uuid', $contextId)->firstOrFail(),
            'division' => Division::where('uuid', $contextId)->firstOrFail(),
            'academic_class' => AcademicClass::where('uuid', $contextId)->firstOrFail(),
            'subject' => Subject::where('uuid', $contextId)->firstOrFail(),
            'library' => Library::where('uuid', $contextId)->firstOrFail(),
            default => tenant(),
        };
    }
}
