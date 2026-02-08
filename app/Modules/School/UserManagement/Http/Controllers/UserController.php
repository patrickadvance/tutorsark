<?php

namespace App\Modules\School\UserManagement\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Modules\School\UserManagement\Actions\CreateSchoolUser;
use App\Modules\School\UserManagement\Actions\UpdateSchoolUser;
use App\Modules\School\UserManagement\Http\Requests\StoreUserRequest;
use App\Modules\School\UserManagement\Http\Requests\UpdateUserRequest;

class UserController extends Controller
{
    use AuthorizesRequests;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = User::with(['roles', 'schools'])
            ->withCount('roles');

        // Search functionality
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by role
        if ($request->filled('role') && $request->role !== 'all') {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        // Filter by email verification status
        if ($request->filled('verified') && $request->verified !== 'all') {
            if ($request->verified === 'verified') {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }

        // Sorting
        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $users = $query->paginate(15)->withQueryString();

        // Add formatted dates to the users
        $users->getCollection()->transform(function ($user) {
            $user->formatted_created_at = $user->created_at->format('M j, Y');
            return $user;
        });

        // Get all roles for filter dropdown
        $roles = Role::orderBy('name')->get();

        return Inertia::render('school/modules/user-management/users/Index', [
            'users' => $users,
            'roles' => $roles,
            'filters' => $request->only(['search', 'role', 'verified', 'sort', 'direction']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('school/modules/user-management/users/Form');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request, CreateSchoolUser $action): RedirectResponse
    {
        $this->authorize('create', User::class);

        $user = $action->handle($request->validated());

        return redirect()->route('school.user-management.users.index')
            ->with('success', 'User created successfully and welcome email sent.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): Response
    {
        $user->load(['roles', 'schools', 'permissions', 'profile']);

        return Inertia::render('school/modules/user-management/users/Show', [
            'user' => $user,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): Response
    {
        $user->load(['roles', 'permissions', 'profile']);

        return Inertia::render('school/modules/user-management/users/Form', [
            'user' => $user,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user, UpdateSchoolUser $action): RedirectResponse
    {
        $this->authorize('update', $user);
        
        $user = $action->handle($user, $request->validated());

        return redirect()->route('school.user-management.users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);
        
        // Prevent deletion of the current user
        if ($user->id === Auth::id()) {
            return redirect()->route('school.user-management.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('school.user-management.users.index')
            ->with('success', 'User deleted successfully.');
    }

    /**
     * Toggle user email verification status.
     */
    public function toggleVerification(User $user): RedirectResponse
    {
        if ($user->email_verified_at) {
            $user->update(['email_verified_at' => null]);
            $message = 'User email verification removed.';
        } else {
            $user->update(['email_verified_at' => now()]);
            $message = 'User email verified.';
        }

        return redirect()->route('school.user-management.users.index')
            ->with('success', $message);
    }

    /**
     * Impersonate a user.
     */
    public function impersonate(User $user): RedirectResponse
    {
        $this->authorize('impersonate', $user);
        
        // Store the original user ID in session
        session(['impersonator_id' => Auth::id()]);
        
        // Log in as the target user
        Auth::login($user);

        return redirect()->route('school.dashboard')
            ->with('success', "You are now impersonating {$user->name}.");
    }

    /**
     * Stop impersonating and return to original user.
     */
    public function stopImpersonating(): RedirectResponse
    {
        $originalUserId = session('impersonator_id');
        
        if (!$originalUserId) {
            return redirect()->route('school.dashboard')
                ->with('error', 'No impersonation session found.');
        }

        $originalUser = User::find($originalUserId);
        
        if (!$originalUser) {
            return redirect()->route('school.dashboard')
                ->with('error', 'Original user not found.');
        }

        // Clear impersonation session
        session()->forget('impersonator_id');
        
        // Log back in as original user
        Auth::login($originalUser);

        return redirect()->route('school.user-management.users.index')
            ->with('success', 'Impersonation stopped successfully.');
    }
}
