<?php

namespace App\Http\Controllers\Staff;

use App\Enums\PlatformRole;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class StaffMemberController extends Controller
{
    /**
     * List all platform staff members.
     */
    public function index(Request $request): Response
    {
        $query = User::withoutSchoolScope()
            ->where('is_platform_staff', true)
            ->with(['roles' => fn ($q) => $q->whereNull('roles.school_id')])
            ->withCount('schools');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name',  'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->input('role') !== 'all') {
            $roleName = $request->input('role');
            $query->whereHas('roles', fn ($q) => $q->where('name', $roleName)->whereNull('roles.school_id'));
        }

        $sortField     = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $members = $query->paginate(20)->withQueryString()
            ->through(fn (User $user) => [
                'id'           => $user->id,
                'name'         => $user->name,
                'email'        => $user->email,
                'verified'     => ! is_null($user->email_verified_at),
                'schools_count' => $user->schools_count,
                'roles'        => $user->roles->pluck('name')->values(),
                'created_at'   => $user->created_at->toISOString(),
            ]);

        $platformRoles = Role::withoutTenancy()
            ->whereNull('school_id')
            ->orderBy('name')
            ->pluck('name');

        return Inertia::render('staff/staff-members/Index', [
            'members'       => $members,
            'platformRoles' => $platformRoles,
            'filters'       => $request->only(['search', 'role', 'sort', 'direction']),
        ]);
    }

    /**
     * Show form to invite a new staff member.
     */
    public function create(): Response
    {
        $platformRoles = Role::withoutTenancy()
            ->whereNull('school_id')
            ->orderBy('name')
            ->get(['id', 'name']);

        $availableRoles = collect(PlatformRole::cases())->map(fn ($r) => [
            'value'       => $r->value,
            'label'       => $r->label(),
            'description' => $r->description(),
        ]);

        return Inertia::render('staff/staff-members/Form', [
            'platformRoles'  => $platformRoles,
            'availableRoles' => $availableRoles,
            'member'         => null,
        ]);
    }

    /**
     * Invite a new staff member (create user + assign platform role).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'roles'    => ['required', 'array', 'min:1'],
            'roles.*'  => ['string', 'exists:roles,name'],
        ]);

        $user = User::withoutSchoolScope()->create([
            'name'               => $validated['name'],
            'email'              => $validated['email'],
            'password'           => Hash::make($validated['password']),
            'is_platform_staff'  => true,
            'email_verified_at'  => now(),
        ]);

        $roles = Role::withoutTenancy()
            ->whereNull('school_id')
            ->whereIn('name', $validated['roles'])
            ->get();

        $user->syncRoles($roles);

        return redirect()->route('staff.staff-members.show', $user)
            ->with('success', 'Staff member invited successfully.');
    }

    /**
     * Show a platform staff member's details.
     */
    public function show(User $staffMember): Response
    {
        $staffMember = User::withoutSchoolScope()
            ->where('is_platform_staff', true)
            ->with([
                'roles' => fn ($q) => $q->whereNull('roles.school_id'),
                'socialAccounts:id,user_id,provider,name,email,avatar,created_at',
            ])
            ->withCount('schools')
            ->findOrFail($staffMember->id);

        // Recent sessions
        $sessions = \Illuminate\Support\Facades\DB::table('sessions')
            ->where('user_id', $staffMember->id)
            ->orderByDesc('last_activity')
            ->limit(5)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);

        $availableRoles = Role::withoutTenancy()
            ->whereNull('school_id')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('staff/staff-members/Show', [
            'member' => [
                'id'           => $staffMember->id,
                'name'         => $staffMember->name,
                'email'        => $staffMember->email,
                'verified'     => ! is_null($staffMember->email_verified_at),
                'verified_at'  => $staffMember->email_verified_at?->toISOString(),
                'two_factor'   => ! is_null($staffMember->two_factor_confirmed_at),
                'schools_count' => $staffMember->schools_count,
                'roles'        => $staffMember->roles->pluck('name')->values(),
                'created_at'   => $staffMember->created_at->toISOString(),
                'updated_at'   => $staffMember->updated_at->toISOString(),
                'social_accounts' => $staffMember->socialAccounts->map(fn ($sa) => [
                    'id'       => $sa->id,
                    'provider' => $sa->provider,
                    'name'     => $sa->name,
                    'email'    => $sa->email,
                    'avatar'   => $sa->avatar,
                    'linked_at' => $sa->created_at->toISOString(),
                ])->values(),
                'sessions' => $sessions->map(fn ($s) => [
                    'ip_address'    => $s->ip_address,
                    'user_agent'    => $s->user_agent,
                    'last_activity' => \Carbon\Carbon::createFromTimestamp($s->last_activity)->toISOString(),
                ])->values(),
            ],
            'availableRoles' => $availableRoles,
        ]);
    }

    /**
     * Update a staff member's roles.
     */
    public function update(Request $request, User $staffMember): RedirectResponse
    {
        $staffMember = User::withoutSchoolScope()
            ->where('is_platform_staff', true)
            ->findOrFail($staffMember->id);

        $validated = $request->validate([
            'roles'   => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $roles = Role::withoutTenancy()
            ->whereNull('school_id')
            ->whereIn('name', $validated['roles'])
            ->get();

        $staffMember->syncRoles($roles);

        return redirect()->route('staff.staff-members.show', $staffMember)
            ->with('success', 'Roles updated successfully.');
    }

    /**
     * Revoke staff access (remove platform roles + unset flag).
     */
    public function destroy(User $staffMember): RedirectResponse
    {
        $staffMember = User::withoutSchoolScope()
            ->where('is_platform_staff', true)
            ->findOrFail($staffMember->id);

        // Remove all platform-level roles
        $platformRoles = $staffMember->roles()
            ->whereNull('school_id')
            ->get();

        $staffMember->removeRole($platformRoles);
        $staffMember->update(['is_platform_staff' => false]);

        return redirect()->route('staff.staff-members.index')
            ->with('success', 'Staff access revoked.');
    }
}
