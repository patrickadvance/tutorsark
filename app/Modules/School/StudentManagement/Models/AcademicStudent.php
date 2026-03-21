<?php

namespace App\Modules\School\StudentManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Enums\AcademicStudentStatus;
use App\Modules\School\StudentManagement\Policies\AcademicStudentPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AcademicStudentPolicy::class)]
class AcademicStudent extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant, HasStatusTracking;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active'   => 'boolean',
            'status'      => AcademicStudentStatus::class,
            'status_at'   => 'datetime',
            'enrolled_at' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ───

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrolledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_by');
    }

    public function studentProfile(): HasOneThrough
    {
        return $this->hasOneThrough(
            StudentProfile::class,
            User::class,
            'id',       // users.id
            'user_id',  // student_profiles.user_id
            'user_id',  // academic_students.user_id
            'id'        // users.id
        );
    }

    // ── Scopes ───

    public function scopeEnrolled($query)
    {
        return $query->where('status', AcademicStudentStatus::ENROLLED);
    }
}
