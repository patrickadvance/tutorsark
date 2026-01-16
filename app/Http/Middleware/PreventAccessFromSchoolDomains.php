<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PreventAccessFromSchoolDomains
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get the request host
        $host = $request->getHost();

        foreach (config('tenancy.central_domains') as $domain) {

            // Check if the host is a subdomain of the main domain
            if ($host !== $domain && Str::endsWith($host, '.'.$domain)) {
                // It's a subdomain, prevent access
                return response('Access denied from school domains.', 403);
            }
        }

        return $next($request);
    }
}
