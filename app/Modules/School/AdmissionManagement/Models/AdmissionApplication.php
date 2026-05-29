<?php

namespace App\Modules\School\AdmissionManagement\Models;

use App\Concerns\HasDocuments;
use App\Modules\School\FinanceManagement\Concerns\HasPayments;
use App\Concerns\HasReviews;
use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\AdmissionManagement\Enums\ApplicationStatus;
use App\Enums\GuardianRelationship;
use App\Modules\School\AdmissionManagement\Policies\AdmissionApplicationPolicy;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Enums\Gender;
use App\Modules\School\FinanceManagement\Models\Payment;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AdmissionApplicationPolicy::class)]
class AdmissionApplication extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant, HasStatusTracking, HasReviews, HasDocuments, HasPayments;

    protected $table = 'admission_applications';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active'        => 'boolean',
            'status'           => ApplicationStatus::class,
            'gender'           => Gender::class,
            'guardian_relationship' => GuardianRelationship::class,
            'date_of_birth'    => 'date',
            'submitted_at'     => 'datetime',
            'status_at'        => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ────────────────────────────────────────────

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function admission(): HasOne
    {
        return $this->hasOne(Admission::class, 'admission_application_id');
    }

    public function admissionSchedule(): BelongsTo
    {
        return $this->belongsTo(AdmissionSchedule::class, 'admission_schedule_id');
    }

    // ── Payment hook ─────────────────────────────────────────────

    public function onPaymentConfirmed(Payment $payment, ?User $confirmedBy = null): void
    {
        if ($this->status === ApplicationStatus::AWAITING_PAYMENT) {
            $this->changeStatus(ApplicationStatus::PENDING, $confirmedBy, 'Application fee confirmed');
        }
    }

    // ── Accessors ────────────────────────────────────────────────

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', ApplicationStatus::PENDING);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ── Helpers ──────────────────────────────────────────────────

    public static function generateReferenceCode(): string
    {
        return 'ADM-' . strtoupper(substr(uniqid(), -6)) . '-' . now()->format('Y');
    }
}
