<?php

namespace App\Modules\School\StudentManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Enums\Gender;
use App\Modules\School\StudentManagement\Enums\StudentStandingStatus;
use App\Modules\School\StudentManagement\Policies\StudentProfilePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Document;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(StudentProfilePolicy::class)]
class StudentProfile extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant, HasStatusTracking;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active'     => 'boolean',
            'status'        => StudentStandingStatus::class,
            'gender'        => Gender::class,
            'status_at'     => 'datetime',
            'date_of_birth' => 'date',
            'admission_date' => 'date',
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
            $no = 'STU/' . now()->format('Y') . '/' . str_pad(random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (self::where('admission_number', $no)->exists());

        return $no;
    }
}
