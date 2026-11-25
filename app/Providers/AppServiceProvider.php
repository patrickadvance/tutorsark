<?php

namespace App\Providers;

use App\Enums\MorphAlias;
use App\Services\Audit\AuditLogger;
use App\Services\Audit\SecurityAuditSubscriber;
use App\Support\Tenancy\TenantAwarePermissionRegistrar;
use App\Validation\TenantAwareValidator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Per-school permission cache entries (Spatie binds its own registrar while booting,
        // so the override is bound here, after package providers have booted).
        $this->app->singleton(PermissionRegistrar::class, TenantAwarePermissionRegistrar::class);

        Relation::morphMap(MorphAlias::toMap());

        $this->configureApiRateLimiting();

        // `exists` validation is confined to the current school (see TenantAwareValidator).
        Validator::resolver(fn ($translator, $data, $rules, $messages, $attributes) => new TenantAwareValidator($translator, $data, $rules, $messages, $attributes));

        $this->configureSecurityAuditing();
    }

    /**
     * Authentication events and API token lifecycle in the audit trail. The token hash is
     * never recorded; only the token's id, name and abilities.
     */
    protected function configureSecurityAuditing(): void
    {
        Event::subscribe(SecurityAuditSubscriber::class);

        PersonalAccessToken::created(fn (PersonalAccessToken $token) => app(AuditLogger::class)->record(
            event: 'api_token.created',
            auditable: $token,
            context: ['name' => $token->name, 'abilities' => $token->abilities, 'expires_at' => $token->expires_at?->toISOString()],
            userId: $token->tokenable_id,
        ));

        PersonalAccessToken::deleted(fn (PersonalAccessToken $token) => app(AuditLogger::class)->record(
            event: 'api_token.revoked',
            auditable: $token,
            context: ['name' => $token->name],
            userId: $token->tokenable_id,
        ));
    }

    /**
     * Rate limits for the /api/v1 REST API.
     *
     * `api-v1` is keyed per user (or IP when unauthenticated) and per school. Set
     * API_V1_RATE_LIMIT=0 to disable it for controlled load tests (experiments E3/E4),
     * so throughput measurements are not capped by throttling.
     */
    protected function configureApiRateLimiting(): void
    {
        RateLimiter::for('api-v1', function (Request $request): Limit {
            $perMinute = (int) config('services.api_v1.rate_limit');

            if ($perMinute <= 0) {
                return Limit::none();
            }

            return Limit::perMinute($perMinute)
                ->by(($request->user()?->getAuthIdentifier() ?? $request->ip()).'|'.tenant('id'));
        });

        RateLimiter::for('api-token', function (Request $request): Limit {
            $perMinute = (int) config('services.api_token.rate_limit');

            if ($perMinute <= 0) {
                return Limit::none();
            }

            return Limit::perMinute($perMinute)
                ->by(Str::lower((string) $request->input('email')).'|'.$request->ip().'|'.tenant('id'));
        });
    }
}
