<?php

namespace App\Models;

use App\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Stancl\Tenancy\Database\Models\Domain as TenantDomain;

class Domain  extends TenantDomain
{
    /** @use HasFactory<\Database\Factories\DomainFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * Define the relationship with the school.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<School, Domain>
     */
    public function school(): BelongsTo
    {
        return $this->tenant();
    }
}
