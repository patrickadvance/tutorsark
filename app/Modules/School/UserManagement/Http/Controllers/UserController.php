<?php

namespace App\Modules\School\UserManagement\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Http\RedirectResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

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

        // Filter by school-level active status
        if ($request->filled('status') && $request->status !== 'all') {
            $isActive = $request->status === 'active';
            $query->whereHas('schools', function ($q) use ($isActive) {
                $q->where('schools.id', tenant('id'))
                  ->where('schoolables.is_active', $isActive);
            });
        }

        // Sorting
        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $users = $query->paginate(15)->withQueryString();

        $currentSchoolId = tenant('id');

        // Add formatted dates and school-level is_active to the users
        $users->getCollection()->transform(function ($user) use ($currentSchoolId) {
            $user->formatted_created_at = $user->created_at->format('M j, Y');
            $user->is_active = (bool) ($user->schools->firstWhere('id', $currentSchoolId)?->pivot?->is_active ?? true);
            return $user;
        });

        // Get all roles for filter dropdown
        $roles = Role::orderBy('name', 'asc')->get();

        return Inertia::render('school/modules/user-management/users/Index', [
            'users' => $users,
            'roles' => $roles,
            'filters' => $request->only(['search', 'role', 'verified', 'status', 'sort', 'direction']),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): Response
    {
        $user->load(['roles', 'schools', 'permissions', 'profile', 'departments']);

        $currentSchoolId = tenant('id');
        $user->is_active = (bool) ($user->schools->firstWhere('id', $currentSchoolId)?->pivot?->is_active ?? true);

        return Inertia::render('school/modules/user-management/users/Show', [
            'user' => array_merge($user->toArray(), [
                'two_factor_enabled' => ! is_null($user->two_factor_confirmed_at),
            ]),
        ]);
    }

    /**
     * Send a password reset link to the user.
     */
    public function sendPasswordReset(User $user): RedirectResponse
    {
        $this->authorize('edit', $user);

        Password::sendResetLink(['email' => $user->email]);

        return back()->with('success', 'Password reset link sent to ' . $user->email . '.');
    }

    /**
     * Resend the email verification notification.
     */
    public function resendVerification(User $user): RedirectResponse
    {
        $this->authorize('edit', $user);

        abort_if(! is_null($user->email_verified_at), 422, 'Email is already verified.');

        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Verification email sent to ' . $user->email . '.');
    }

    /**
     * Toggle the school-level active status for a user.
     */
    public function toggleActive(User $user): RedirectResponse
    {
        $this->authorize('toggleActive', $user);

        $currentSchoolId = tenant('id');
        $currentlyActive = (bool) ($user->schools()->where('schools.id', $currentSchoolId)->first()?->pivot?->is_active ?? true);

        $user->schools()->updateExistingPivot($currentSchoolId, ['is_active' => ! $currentlyActive]);

        $message = $currentlyActive ? 'User deactivated for this school.' : 'User activated for this school.';

        return back()->with('success', $message);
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

        $originalUser = User::find($originalUserId, ['*']);
        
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
