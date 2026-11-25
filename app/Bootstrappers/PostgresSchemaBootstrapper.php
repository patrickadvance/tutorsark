<?php

namespace App\Bootstrappers;

use App\Support\Tenancy\SchemaPerTenant;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Schema-per-tenant counterpart of PostgresRowLevelSecurityBootstrapper (E5 comparator).
 *
 * On bootstrap the default connection's search_path becomes "{school schema}, public"; on revert
 * it returns to the configured path, so no school schema outlives the request or job that set it.
 * Does nothing unless tenancy.isolation is 'schema'.
 */
class PostgresSchemaBootstrapper implements TenancyBootstrapper
{
    public function __construct(private SchemaPerTenant $schemaPerTenant) {}

    public function bootstrap(Tenant $tenant): void
    {
        if ($this->schemaPerTenant->isEnabled()) {
            $this->schemaPerTenant->enterTenantContext($tenant->getTenantKey());
        }
    }

    public function revert(): void
    {
        if ($this->schemaPerTenant->isEnabled()) {
            $this->schemaPerTenant->leaveTenantContext();
        }
    }

    /**
     * A reconnect opens a fresh session on the central search_path; re-apply the school that is
     * active right now so tenant queries keep reaching its schema.
     */
    public function reapplyAfterReconnect(): void
    {
        if (tenancy()->initialized && $this->schemaPerTenant->isEnabled()) {
            $this->schemaPerTenant->enterTenantContext(tenant()->getTenantKey());
        }
    }
}
