<?php

namespace App\Listeners\Tenancy;

use App\Support\Tenancy\SchemaPerTenant;
use Stancl\Tenancy\Events\TenantCreated;

/**
 * Schema-per-tenant comparator: give a new school its schema before any setup job writes to it.
 * Runs synchronously, ahead of the (possibly queued) tenant setup pipeline.
 */
class ProvisionTenantSchema
{
    public function __construct(private SchemaPerTenant $schemaPerTenant) {}

    public function handle(TenantCreated $event): void
    {
        if ($this->schemaPerTenant->isEnabled()) {
            $this->schemaPerTenant->provision($event->tenant->getTenantKey());
        }
    }
}
