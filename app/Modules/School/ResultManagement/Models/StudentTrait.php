<?php

namespace App\Modules\School\ResultManagement\Models;

use App\Concerns\HasUuids;
use App\Models\Scopes\HybridTenantScope;
use App\Modules\School\ResultManagement\Enums\TraitCategory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ScopedBy(HybridTenantScope::class)]
class StudentTrait extends Model
{
    use SoftDeletes, HasUuids;

    protected $table = 'student_traits';

    protected $guarded = [];

    protected $casts = [
        'category'   => TraitCategory::class,
        'position'   => 'integer',
        'is_active'  => 'boolean',
        'is_system'  => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(StudentTraitRating::class);
    }
}
