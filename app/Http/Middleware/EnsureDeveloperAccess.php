<?php

namespace App\Http\Middleware;

use App\Features\DeveloperAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Pennant\Feature;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeveloperAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Feature::for(Auth::user())->active(DeveloperAccess::class)) {
            return redirect()->route('school.settings.developer.index');
        }

        return $next($request);
    }
}
