<?php

namespace App\Modules\School\AdmissionManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\AdmissionManagement\Enums\AdmissionStatus;
use App\Modules\School\AdmissionManagement\Policies\AdmissionPolicy;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AdmissionPolicy::class)]
class Admission extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $table = 'admissions';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'admitted_at' => 'datetime',
            'status' => AdmissionStatus::class,
            'status_at' => 'datetime',
            'acceptance_deadline' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships
    public function admissionApplication(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function admittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admitted_by');
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'academic_class_id');
    }

    public function statusBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_by');
    }

    // ── Helpers
    public static function generateAdmissionNumber(): string
    {
        $year = now()->format('Y');

        do {
            $next = self::withoutGlobalScopes()
                ->whereYear('created_at', $year)
                ->lockForUpdate()
                ->pluck('id')->count() + 1;

            $no = 'ADM/'.$year.'/'.str_pad($next, 4, '0', STR_PAD_LEFT);
        } while (self::withoutGlobalScopes()->where('admission_number', $no)->exists());

        return $no;
    }
}
