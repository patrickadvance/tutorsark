<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records rejected API requests (401 unauthenticated, 403 forbidden) in the audit trail,
 * e.g. forged/expired tokens, cross-school token reuse and RBAC denials.
 */
class AuditAccessDenials
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (in_array($response->getStatusCode(), [Response::HTTP_UNAUTHORIZED, Response::HTTP_FORBIDDEN], true)) {
            $this->auditLogger->record(
                event: $response->getStatusCode() === Response::HTTP_UNAUTHORIZED ? 'access.unauthenticated' : 'access.denied',
                context: [
                    'status' => $response->getStatusCode(),
                    'route' => $request->route()?->getName(),
                    'token_id' => $request->user()?->currentAccessToken()?->id ?? null,
                ],
                userId: $request->user()?->getAuthIdentifier(),
            );
        }

        return $response;
    }
}
