<?php

namespace App\Http\Middleware;

use App\Models\ScopedRole;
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
                    ? ScopedRole::where('user_id', $request->user()->id)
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
        ];
    }
}
