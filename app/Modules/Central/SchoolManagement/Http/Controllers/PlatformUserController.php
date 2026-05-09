<?php

namespace App\Modules\Central\SchoolManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformUserController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::withoutSchoolScope()
            ->with(['roles'])
            ->withCount('schools');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name',  'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->input('role') !== 'all') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $request->input('role')));
        }

        if ($request->filled('verified') && $request->input('verified') !== 'all') {
            if ($request->input('verified') === 'verified') {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }

        $sortField     = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $users = $query->paginate(20)->withQueryString()
            ->through(fn (User $user) => [
                'id'           => $user->id,
                'name'         => $user->name,
                'email'        => $user->email,
                'verified'     => ! is_null($user->email_verified_at),
                'schools_count' => $user->schools_count,
                'roles'        => $user->roles->pluck('name'),
                'created_at'   => $user->created_at->toISOString(),
            ]);

        // Central (non-tenant) roles only — school_id is null for platform-level roles
        $roles = Role::withoutTenancy()->whereNull('school_id')->orderBy('name')->pluck('name');

        return Inertia::render('staff/users/Index', [
            'users'   => $users,
            'roles'   => $roles,
            'filters' => $request->only(['search', 'role', 'verified', 'sort', 'direction']),
        ]);
    }

    public function show(User $user): Response
    {
        $user = User::withoutSchoolScope()
            ->with(['roles', 'schools:id,uuid,name,email,logo,status', 'socialAccounts:id,user_id,provider,name,email,avatar,created_at'])
            ->withCount('schools')
            ->findOrFail($user->id);

        // Recent sessions from the sessions table
        $sessions = \Illuminate\Support\Facades\DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->limit(5)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);

        return Inertia::render('staff/users/Show', [
            'user' => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'verified'      => ! is_null($user->email_verified_at),
                'verified_at'   => $user->email_verified_at?->toISOString(),
                'two_factor'    => ! is_null($user->two_factor_confirmed_at),
                'schools_count' => $user->schools_count,
                'roles'         => $user->roles->pluck('name'),
                'created_at'    => $user->created_at->toISOString(),
                'updated_at'    => $user->updated_at->toISOString(),
                'schools'       => $user->schools->map(fn ($s) => [
                    'id'        => $s->id,
                    'uuid'      => $s->uuid,
                    'name'      => $s->name,
                    'email'     => $s->email,
                    'logo'      => $s->logo,
                    'status'    => $s->status,
                    'is_active' => (bool) ($s->pivot->is_active ?? true),
                ])->values(),
                'social_accounts' => $user->socialAccounts->map(fn ($sa) => [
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
        ]);
    }
}
