<?php

namespace App\Modules\School\StudentManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\Document;
use App\Models\User;
use App\Modules\School\StudentManagement\Enums\StudentStandingStatus;
use App\Modules\School\StudentManagement\Policies\StudentProfilePolicy;
use Database\Factories\StudentProfileFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(StudentProfilePolicy::class)]
class StudentProfile extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasStatusTracking, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status' => StudentStandingStatus::class,
            'status_at' => 'datetime',
            'admission_date' => 'datetime:Y-m-d',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ───

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class, 'student_id', 'user_id');
    }

    public function academicStudents(): HasMany
    {
        return $this->hasMany(AcademicStudent::class, 'user_id', 'user_id');
    }

    // ── Scopes ───

    public function scopeActive($query)
    {
        return $query->where('status', StudentStandingStatus::ACTIVE);
    }

    // ── Helpers ───

    public static function generateAdmissionNumber(): string
    {
        do {
            $no = 'STU/'.now()->format('Y').'/'.str_pad(random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (self::where('admission_number', $no)->exists());

        return $no;
    }

    protected static function newFactory(): StudentProfileFactory
    {
        return StudentProfileFactory::new();
    }
}
