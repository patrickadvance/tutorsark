<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Middleware\ScopeSessions;
use Stancl\Tenancy\Middleware\CheckTenantForMaintenanceMode;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenancyForFortify
{
    /**
     * Tenant middleware stack to be applied on school domains.
     *
     * @var array<int, class-string>
     */
    protected array $tenantMiddleware = [
        InitializeTenancyByDomain::class,
        PreventAccessFromCentralDomains::class,
        ScopeSessions::class,
        CheckTenantForMaintenanceMode::class,
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isTenantDomain($request)) {
            return $this->applyTenantMiddleware($request, $next);
        }

        return $next($request);
    }

    /**
     * Determine if the request is for a tenant domain.
     */
    protected function isTenantDomain(Request $request): bool
    {
        $host = $request->getHost();
        $centralDomains = config('tenancy.central_domains', []);

        foreach ($centralDomains as $centralDomain) {
            if ($this->isSubdomainOf($host, $centralDomain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the host is a subdomain of the given central domain.
     */
    protected function isSubdomainOf(string $host, string $centralDomain): bool
    {
        return $host !== $centralDomain && Str::endsWith($host, '.' . $centralDomain);
    }

    /**
     * Apply the tenant middleware stack to the request.
     */
    protected function applyTenantMiddleware(Request $request, Closure $next): Response
    {
        $pipeline = $this->buildMiddlewarePipeline();
        
        return $this->executeMiddlewarePipeline($pipeline, $request, $next);
    }

    /**
     * Build the middleware pipeline with instantiated middleware objects.
     *
     * @return array<int, object>
     */
    protected function buildMiddlewarePipeline(): array
    {
        return array_map(fn($middlewareClass) => app($middlewareClass), $this->tenantMiddleware);
    }

    /**
     * Execute the middleware pipeline in the correct order.
     */
    protected function executeMiddlewarePipeline(array $pipeline, Request $request, Closure $next): Response
    {
        $finalNext = $next;

        foreach (array_reverse($pipeline) as $middleware) {
            $finalNext = fn($req) => $middleware->handle($req, $finalNext);
        }

        return $finalNext($request);
    }
}
