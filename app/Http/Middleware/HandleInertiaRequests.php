<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Models\ScopedRole;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Laravel\Pennant\Feature;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
                'permissions' => $request->user()
                    ? $request->user()->getPermissionsViaRoles()->pluck('name')
                        ->merge($request->user()->permissions->pluck('name'))
                        ->unique()->values()
                    : [],
                'roles' => $request->user()
                    ? $request->user()->roles->pluck('name')
                    : [],
                'scopedRoles' => $request->user()
                    ? ScopedRole::query()->where('user_id', $request->user()->id)
                        ->active()
                        ->with('role:id,name')
                        ->get(['id', 'role_id', 'roleable_type', 'roleable_id'])
                        ->filter(fn ($sr) => $sr->role !== null)
                        ->map(fn ($sr) => [
                            'roleableType' => $sr->roleable_type,
                            'roleableId'   => $sr->roleable_id,
                            'role'         => $sr->role->name,
                        ])
                        ->values()
                    : [],
            ],
            'app' => [
                'domain' => config('app.domain', 'localhost'),
            ],
            'school_url' => $this->resolveSchoolUrl($request),
            'staff_url'  => $this->resolveStaffUrl($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'csrfToken' => csrf_token(),
            'school' => tenant(),
            'school_social_links' => [
                'facebook'  => config('school.social_media_links.facebook'),
                'twitter'   => config('school.social_media_links.twitter'),
                'instagram' => config('school.social_media_links.instagram'),
                'linkedin'  => config('school.social_media_links.linkedin'),
                'youtube'   => config('school.social_media_links.youtube'),
            ],
            'features' => Feature::all(),
            'flash' => [
                'success'        => $request->session()->get('success'),
                'error'          => $request->session()->get('error'),
                'message'        => $request->session()->get('message'),
                'status'         => $request->session()->get('status'),
                'reference_code' => $request->session()->get('reference_code'),
            ],
            'activePortal'     => $request->attributes->get('active_portal')?->value,
            'availablePortals' => collect($request->attributes->get('available_portals', []))
                ->map(fn ($portal) => [
                    'value'       => $portal->value,
                    'label'       => $portal->label(),
                    'description' => $portal->description(),
                    'icon'        => $portal->icon(),
                    'color'       => $portal->color(),
                ])
                ->values(),
            // ── Widget filter data ─────────────────────────────────────────
            // Only share on tenant-initialised requests (school domains).
            // Returns lightweight shape: id, uuid, name — no heavy relations.
            'widgetFilters' => tenancy()->initialized ? $this->widgetFilters() : null,
            'vapidPublicKey' => config('webpush.vapid.public_key'),
        ];
    }

    /**
     * Build the session/term data used by the widget filter bar.
     * Loaded once per page request; widgets read from Inertia shared props.
     */
    private function resolveStaffUrl(Request $request): ?string
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        $platformRoles = collect(\App\Enums\PlatformRole::cases())->map(fn ($r) => $r->value)->toArray();

        if (! $user->hasAnyRole($platformRoles)) {
            return null;
        }

        return (config('app.secure') ? 'https' : 'http') . '://' . config('app.staff_domain') . '/dashboard';
    }

    private function resolveSchoolUrl(Request $request): ?string
    {
        // On a tenant (school) domain, use the current tenant's domain.
        if (tenancy()->initialized) {
            $domain = tenant()->domains()->first();
            return $domain ? (config('app.secure') ? 'https' : 'http') . '://' . $domain->domain . '/dashboard' : null;
        }

        // On the central domain, resolve from the authenticated user's current_school_id.
        $user = $request->user();
        if (! $user || ! $user->current_school_id) {
            return null;
        }

        $school = School::query()->find($user->current_school_id);
        $domain = $school?->domains()->first();

        return $domain ? (config('app.secure') ? 'https' : 'http') . '://' . $domain->domain . '/dashboard' : null;
    }

    private function widgetFilters(): array
    {
        $sessions = AcademicSession::select('id', 'uuid', 'name', 'status')
            ->with(['terms:id,uuid,name,status,academic_session_id'])
            ->orderByDesc('created_at')
            ->take(10)
            ->get()
            ->map(fn ($s) => [
                'id'     => $s->id,
                'uuid'   => $s->uuid,
                'name'   => $s->name,
                'status' => $s->status?->value,
                'terms'  => $s->terms->map(fn ($t) => [
                    'id'     => $t->id,
                    'uuid'   => $t->uuid,
                    'name'   => $t->name,
                    'status' => $t->status?->value,
                ])->values(),
            ])
            ->values();

        // Pre-select the active session and its active term as defaults.
        $activeSession = $sessions->firstWhere('status', TermStatus::ACTIVE->value)
            ?? $sessions->first();

        $activeTerm = null;
        if ($activeSession) {
            $activeTerm = collect($activeSession['terms'])->firstWhere('status', TermStatus::ACTIVE->value)
                ?? collect($activeSession['terms'])->last();
        }

        return [
            'sessions'             => $sessions,
            'defaultSessionId'     => $activeSession['id']   ?? null,
            'defaultSessionUuid'   => $activeSession['uuid'] ?? null,
            'defaultTermId'        => $activeTerm['id']      ?? null,
            'defaultTermUuid'      => $activeTerm['uuid']    ?? null,
        ];
    }
}
