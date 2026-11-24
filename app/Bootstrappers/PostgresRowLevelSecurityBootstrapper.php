<?php

namespace App\Bootstrappers;

use App\Support\Tenancy\RowLevelSecurity;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Enforces database-level tenant isolation for every tenant request and queued job.
 *
 * On bootstrap the default connection assumes the restricted runtime role and receives the
 * trusted tenant id (taken from the resolved tenant, never from user input). On revert both
 * are reset so the context cannot persist into an unrelated request or job.
 */
class PostgresRowLevelSecurityBootstrapper implements TenancyBootstrapper
{
    /** Tenant id currently applied to the session, used to re-apply after reconnects. */
    public static int|string|null $activeTenantId = null;

    public function __construct(private RowLevelSecurity $rowLevelSecurity) {}

    public function bootstrap(Tenant $tenant): void
    {
        if (! $this->rowLevelSecurity->isSupported()) {
            return;
        }

        static::$activeTenantId = $tenant->getTenantKey();

        $this->rowLevelSecurity->enterTenantContext(static::$activeTenantId);
    }

    public function revert(): void
    {
        if (static::$activeTenantId === null) {
            return;
        }

        static::$activeTenantId = null;

        if ($this->rowLevelSecurity->isSupported()) {
            $this->rowLevelSecurity->leaveTenantContext();
        }
    }

    /**
     * A reconnect opens a fresh session as the owner role, which would bypass RLS.
     * Re-apply the tenant context so the session stays restricted (fail closed).
     */
    public function reapplyAfterReconnect(): void
    {
        if (static::$activeTenantId !== null && $this->rowLevelSecurity->isSupported()) {
            $this->rowLevelSecurity->enterTenantContext(static::$activeTenantId);
        }
    }
}
