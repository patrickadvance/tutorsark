<?php

namespace App\Http\Controllers\School;

use App\Enums\PortalEnum;
use App\Http\Controllers\Controller;
use App\Services\PortalResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class PortalSwitchController extends Controller
{
    /**
     * Switch the authenticated user's active portal for the current tenant.
     *
     * Only portals the user already has access to (derived from their roles)
     * are accepted — attempting to switch to an inaccessible portal aborts 403.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'portal' => ['required', 'string', new Enum(PortalEnum::class)],
        ]);

        $portal   = PortalEnum::from($validated['portal']);
        $resolver = new PortalResolver($request);

        $resolver->switchTo($request->user(), $portal);

        return redirect()->to('/dashboard')
            ->with('success', "Switched to {$portal->label()} portal.");
    }
}
