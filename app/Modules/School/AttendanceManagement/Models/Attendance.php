<?php

namespace App\Modules\School\AttendanceManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Models\User;
use App\Modules\School\AttendanceManagement\Enums\AttendanceStatus;
use App\Modules\School\AttendanceManagement\Policies\AttendancePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AttendancePolicy::class)]
class Attendance extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date'       => 'date:Y-m-d',
            'status'     => AttendanceStatus::class,
            'is_late'    => 'boolean',
            'is_excused' => 'boolean',
            'check_in'   => 'datetime:H:i',
            'check_out'  => 'datetime:H:i',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ──────────────────────────────────────────────────────

    /** The entity whose attendance is being recorded (AcademicStudent, StaffProfile, …). */
    public function attendable(): MorphTo
    {
        return $this->morphTo();
    }

    /** The context in which attendance was taken (AcademicClass, Department, …). */
    public function contextable(): MorphTo
    {
        return $this->morphTo();
    }

    public function checkInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'check_in_by');
    }

    public function checkOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'check_out_by');
    }

    // ── Scopes ──────────────────────────────────────────────────────────────

    public function scopeForClass($query, int $classId)
    {
        return $query->where('contextable_type', AcademicClass::class)
                     ->where('contextable_id', $classId);
    }
}

