<?php

namespace App\Modules\School\FeesManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\FeesManagement\Policies\FeeStructurePolicy;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\FeesManagement\Observers\FeeStructureObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[ObservedBy(FeeStructureObserver::class)]
#[UsePolicy(FeeStructurePolicy::class)]
class FeeStructure extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $table = 'fee_structures';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'is_optional' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class, 'school_class_id', 'school_class_id');
    }

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function scopeApplicableToAcademicClass(Builder $query, AcademicClass $academicClass): Builder
    {
        return $query
            ->where('academic_session_id', $academicClass->academic_session_id)
            ->where('school_class_id', $academicClass->school_class_id);
    }
}
