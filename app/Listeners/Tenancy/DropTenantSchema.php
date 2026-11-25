<?php

namespace App\Listeners\Tenancy;

use App\Support\Tenancy\SchemaPerTenant;
use Stancl\Tenancy\Events\TenantDeleted;

/**
 * Schema-per-tenant comparator: remove a deleted school's schema and all of its data.
 */
class DropTenantSchema
{
    public function __construct(private SchemaPerTenant $schemaPerTenant) {}

    public function handle(TenantDeleted $event): void
    {
        if ($this->schemaPerTenant->isEnabled()) {
            $this->schemaPerTenant->drop($event->tenant->getTenantKey());
        }
    }
}
