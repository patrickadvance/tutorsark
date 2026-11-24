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
 *
 * No tenant state is kept here: after a reconnect the context is re-derived from the live
 * tenancy instance, so a context can never outlive the request/application that set it.
 */
class PostgresRowLevelSecurityBootstrapper implements TenancyBootstrapper
{
    public function __construct(private RowLevelSecurity $rowLevelSecurity) {}

    public function bootstrap(Tenant $tenant): void
    {
        if ($this->rowLevelSecurity->isSupported()) {
            $this->rowLevelSecurity->enterTenantContext($tenant->getTenantKey());
        }
    }

    public function revert(): void
    {
        if ($this->rowLevelSecurity->isSupported()) {
            $this->rowLevelSecurity->leaveTenantContext();
        }
    }

    /**
     * A reconnect opens a fresh session as the owner role, which would bypass RLS.
     * Re-apply the context of the tenant that is active right now (fail closed).
     */
    public function reapplyAfterReconnect(): void
    {
        if (tenancy()->initialized && $this->rowLevelSecurity->isSupported()) {
            $this->rowLevelSecurity->enterTenantContext(tenant()->getTenantKey());
        }
    }
}
