<?php

namespace App\Modules\School\FinanceManagement\Models;

use App\Concerns\HasUuids;
use App\Models\Scopes\HybridTenantScope;
use App\Modules\School\FinanceManagement\Policies\FeeTypePolicy;
use App\Observers\FeeTypeObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(FeeTypePolicy::class)]
#[ScopedBy(HybridTenantScope::class)]
#[ObservedBy(FeeTypeObserver::class)]
class FeeType extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'fee_types';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function isSystem(): bool
    {
        return (bool) $this->is_system;
    }

    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }
}
