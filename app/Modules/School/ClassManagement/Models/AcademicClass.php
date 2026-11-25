<?php

namespace App\Modules\School\ClassManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasRoleHolders;
use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Enums\SchoolRole;
use App\Models\User;
use App\Modules\School\ClassManagement\Enums\AcademicClassStatus;
use App\Modules\School\ClassManagement\Policies\AcademicClassPolicy;
use App\Modules\School\FinanceManagement\Models\FeeStructure;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use App\Modules\School\ResultManagement\Models\ScoreType;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Observers\AcademicClassObserver;
use Database\Factories\AcademicClassFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[ObservedBy(AcademicClassObserver::class)]
#[UsePolicy(AcademicClassPolicy::class)]
class AcademicClass extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasRoleHolders, HasStatusTracking, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'status' => AcademicClassStatus::class,
        'is_active' => 'boolean',
        'status_at' => 'datetime',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * The class arm this academic class is based on.
     *
     * @return BelongsTo<ClassArm, AcademicClass>
     */
    public function arm(): BelongsTo
    {
        return $this->belongsTo(ClassArm::class, 'class_arm_id');
    }

    /**
     * The academic session this class belongs to.
     *
     * @return BelongsTo<AcademicSession, AcademicClass>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    /**
     * The classroom assigned to this academic class.
     *
     * @return BelongsTo<ClassRoom, AcademicClass>
     */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_room_id');
    }

    /**
     * The current active Class Teacher.
     */
    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'class_teacher_id');
    }

    /**
     * The current active Assistant Class Teacher.
     */
    public function assistantClassTeacher(): HasOneThrough
    {
        return $this->contextRoleHolder(SchoolRole::ASSISTANT_CLASS_TEACHER);
    }

    /**
     * Subjects assigned to this academic class via the subject_allocations pivot.
     *
     * @return BelongsToMany<Subject>
     */
    public function gradingSystem(): BelongsTo
    {
        return $this->belongsTo(GradingSystem::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_allocations', 'academic_class_id', 'subject_id')
            ->withPivot(['uuid', 'teacher_id'])
            ->withTimestamps();
    }

    public function subjectAllocations(): HasMany
    {
        return $this->hasMany(SubjectAllocation::class, 'academic_class_id');
    }

    public function scoreTypes(): HasMany
    {
        return $this->hasMany(ScoreType::class)->orderBy('position');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class, 'school_class_id', 'school_class_id');
    }

    public function applicableFeeStructures(): Builder
    {
        return FeeStructure::applicableToAcademicClass($this);
    }

    public function students(): HasMany
    {
        return $this->hasMany(AcademicStudent::class, 'academic_class_id');
    }

    protected static function newFactory(): AcademicClassFactory
    {
        return AcademicClassFactory::new();
    }
}
