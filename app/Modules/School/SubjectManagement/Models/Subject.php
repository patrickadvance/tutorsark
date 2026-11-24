<?php

namespace App\Modules\School\SubjectManagement\Models;

use App\Concerns\HasUuids;
use App\Models\Scopes\HybridTenantScope;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\SubjectManagement\Policies\SubjectPolicy;
use App\Observers\SubjectObserver;
use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(SubjectPolicy::class)]
#[ScopedBy(HybridTenantScope::class)]
#[ObservedBy(SubjectObserver::class)]
class Subject extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public static function types(): array
    {
        return ['core', 'elective', 'optional'];
    }

    public function isSystem(): bool
    {
        return (bool) $this->is_system;
    }

    /**
     * The current active Subject Head.
     */
    public function subjectHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_head_id');
    }

    /**
     * The allocations for this subject across academic classes.
     *
     * @return HasMany<SubjectAllocation>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(SubjectAllocation::class, 'subject_id');
    }

    /**
     * Academic classes this subject is taught in, via the subject_allocations pivot.
     * Each class carries a SubjectAllocation pivot with teacher() and term().
     *
     * @return BelongsToMany<AcademicClass>
     */
    public function academicClasses(): BelongsToMany
    {
        return $this->belongsToMany(AcademicClass::class, 'subject_allocations', 'subject_id', 'academic_class_id')
            ->withPivot(['uuid', 'teacher_id'])
            ->withTimestamps();
    }

    protected static function newFactory(): SubjectFactory
    {
        return SubjectFactory::new();
    }
}
