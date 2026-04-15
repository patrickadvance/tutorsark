<?php

namespace App\Modules\School\ResultManagement\Models;

use App\Concerns\HasUuids;
use App\Models\Scopes\HybridTenantScope;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\SubjectResult;
use App\Modules\School\ResultManagement\Policies\GradingSystemPolicy;
use App\Observers\GradingSystemObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(GradingSystemPolicy::class)]
#[ScopedBy(HybridTenantScope::class)]
#[ObservedBy(GradingSystemObserver::class)]
class GradingSystem extends Model
{
    use HasFactory, SoftDeletes, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'is_system'  => 'boolean',
        'is_active'  => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function isSystem(): bool
    {
        return (bool) $this->is_system;
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function scales(): HasMany
    {
        return $this->hasMany(GradingScale::class)->orderBy('position');
    }

    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class);
    }

    public function subjectResults(): HasMany
    {
        return $this->hasMany(SubjectResult::class);
    }

}
