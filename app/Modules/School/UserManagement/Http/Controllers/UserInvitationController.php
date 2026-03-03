<?php

namespace App\Modules\School\UserManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\UserManagement\Actions\AcceptUserInvitation;
use App\Modules\School\UserManagement\Actions\SendUserInvitation;
use App\Modules\School\UserManagement\Http\Requests\StoreUserInvitationRequest;
use App\Modules\School\UserManagement\Models\UserInvitation;
use App\Modules\School\UserManagement\Notifications\UserInvitationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;


class UserInvitationController extends Controller
{
    // ─── Admin Routes ─────────────────────────────────────────────────────────

    /**
     * Display all invitations for the current school.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', UserInvitation::class);

        $query = UserInvitation::with('inviter')
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('email', 'like', '%' . $request->search . '%')
                  ->orWhere('name', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $invitations = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/user-management/user-invitations/Index', [
            'invitations' => $invitations,
            'filters'     => $request->only(['search', 'status']),
        ]);
    }

    /**
     * Send a new invitation.
     */
    public function store(StoreUserInvitationRequest $request, SendUserInvitation $action): RedirectResponse
    {
        $this->authorize('create', UserInvitation::class);

        $action->handle($request->validated(), Auth::user());

        return redirect()->route('school.user-management.user-invitations.index')
            ->with('success', 'Invitation sent successfully.');
    }

    /**
     * Cancel a pending invitation (mark as cancelled; do not delete).
     */
    public function destroy(UserInvitation $user_invitation): RedirectResponse
    {
        $this->authorize('delete', $user_invitation);

        if (! $user_invitation->isPending()) {
            return back()->with('error', 'Only pending invitations can be cancelled.');
        }

        $user_invitation->update([
            'status'    => 'cancelled',
            'status_at' => now(),
            'status_by' => Auth::id(),
        ]);

        return redirect()->route('school.user-management.user-invitations.index')
            ->with('success', 'Invitation cancelled.');
    }

    /**
     * Resend invitation email.
     */
    public function resend(UserInvitation $userInvitation): RedirectResponse
    {
        $this->authorize('resend', $userInvitation);

        if (! $userInvitation->isPending()) {
            return back()->with('error', 'Only pending invitations can be resent.');
        }

        $userInvitation->update(['expires_at' => now()->addDays(7)]);

        Notification::route('mail', $userInvitation->email)
            ->notify(new UserInvitationNotification($userInvitation));

        return back()->with('success', 'Invitation resent successfully.');
    }

    // ─── Public Routes (token-based) ─────────────────────────────────────────

    /**
     * Show the invitation accept/decline page.
     */
    public function show(string $token): Response|RedirectResponse
    {
        $invitation = UserInvitation::where('token', $token)
            ->whereNull('deleted_at')
            ->first();

        if (! $invitation) {
            abort(404, 'Invitation not found.');
        }

        $school     = tenant();
        $schoolName = $school->name ?? config('school.name', config('app.name'));

        // Check whether the invited email already has a central account
        $isRegistered = User::withoutSchoolScope()
            ->where('email', $invitation->email)
            ->exists();

        return Inertia::render('school/invitations/Accept', [
            'invitation'   => $invitation->only('id', 'email', 'name', 'message', 'status', 'expires_at', 'status_at'),
            'expired'      => $invitation->isExpired(),
            'auth'         => Auth::check() ? Auth::user()->only('id', 'email', 'name') : null,
            'schoolName'   => $schoolName,
            'isRegistered' => $isRegistered,
        ]);
    }

    /**
     * Register a new account and accept the invitation in one step.
     * Only available when the invited email is not yet registered centrally.
     */
    public function register(Request $request, string $token, AcceptUserInvitation $action): RedirectResponse
    {
        $invitation = UserInvitation::where('token', $token)
            ->whereNull('deleted_at')
            ->first();

        if (! $invitation || ! $invitation->isPending()) {
            return redirect()->route('school.invitations.show', $token)
                ->with('error', 'This invitation is no longer valid.');
        }

        if ($invitation->isExpired()) {
            return redirect()->route('school.invitations.show', $token)
                ->with('error', 'This invitation has expired.');
        }

        // Guard: block if the email already has a central account
        $alreadyRegistered = User::withoutSchoolScope()
            ->where('email', $invitation->email)
            ->exists();

        if ($alreadyRegistered) {
            return redirect()->route('school.invitations.show', $token)
                ->with('error', 'An account with this email already exists. Please log in to accept the invitation.');
        }

        $validated = $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required'],
        ]);

        // Create the central user — the UserObserver will auto-attach them to the current school
        $user = User::create([
            'name'              => $validated['name'],
            'email'             => $invitation->email,
            'password'          => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        Auth::login($user);

        $action->handle($invitation, $user);

        return redirect()->route('school.dashboard')
            ->with('success', 'Welcome! Your account has been created and you have joined ' . tenant()->name . '.');
    }

    /**
     * Accept the invitation (requires the user to be authenticated).
     */
    public function accept(string $token, AcceptUserInvitation $action): RedirectResponse
    {
        $invitation = UserInvitation::where('token', $token)
            ->whereNull('deleted_at')
            ->first();

        if (! $invitation || ! $invitation->isPending()) {
            return redirect()->route('school.invitations.show', $token)
                ->with('error', 'This invitation is no longer valid.');
        }

        if ($invitation->isExpired()) {
            return redirect()->route('school.invitations.show', $token)
                ->with('error', 'This invitation has expired.');
        }

        $user = Auth::user();

        if (strtolower($user->email) !== strtolower($invitation->email)) {
            return redirect()->route('school.invitations.show', $token)
                ->with('error', 'You must be logged in with the email address this invitation was sent to.');
        }

        $action->handle($invitation, $user);

        return redirect()->route('school.dashboard')
            ->with('success', 'Welcome! You have joined the school successfully.');
    }

    /**
     * Decline the invitation (no auth required).
     */
    public function decline(string $token): RedirectResponse
    {
        $invitation = UserInvitation::where('token', $token)
            ->whereNull('deleted_at')
            ->first();

        if (! $invitation || ! $invitation->isPending()) {
            return redirect()->route('school.invitations.show', $token)
                ->with('error', 'This invitation is no longer valid.');
        }

        $invitation->update([
            'status'    => 'declined',
            'status_at' => now(),
            'status_by' => null, // anonymous — no account required to decline
        ]);

        return redirect()->route('school.invitations.show', $token)
            ->with('success', 'Invitation declined.');
    }
}
