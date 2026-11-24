<?php

namespace App\Modules\School\SessionManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\AdmissionManagement\Models\AdmissionSchedule;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Policies\AcademicSessionPolicy;
use Database\Factories\AcademicSessionFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AcademicSessionPolicy::class)]
class AcademicSession extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'year' => 'integer',
        'status' => TermStatus::class,
        'max_terms' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Route model binding uses UUID.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * The terms that belong to this academic session.
     *
     * @return HasMany<Term>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class, 'academic_session_id')->orderBy('position');
    }

    /**
     * The current term(s) in this session.
     *
     * @return HasMany<Term>
     */
    public function currentTerm(): HasMany
    {
        return $this->hasMany(Term::class, 'academic_session_id')->where('status', TermStatus::ACTIVE);
    }

    /**
     * Start date = earliest term start_date.
     */
    public function getStartDateAttribute(): ?string
    {
        return $this->terms()->min('start_date');
    }

    /**
     * End date = latest term end_date.
     */
    public function getEndDateAttribute(): ?string
    {
        return $this->terms()->max('end_date');
    }

    /**
     * Scope a query to only include current sessions.
     *
     * @param  mixed  $query
     */
    public function scopeActive($query)
    {
        return $query->where('status', TermStatus::ACTIVE);
    }

    /**
     * The academic classes in this session.
     *
     * @return HasMany<AcademicClass>
     */
    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class, 'academic_session_id');
    }

    public function admissionSchedules(): HasMany
    {
        return $this->hasMany(AdmissionSchedule::class, 'academic_session_id');
    }

    /**
     * Recalculate and persist this session's status based on the overall date
     * span of its terms (earliest start_date → latest end_date).
     * If there are no terms, the status remains unchanged.
     */
    public function syncStatus(): void
    {
        $newStatus = $this->deriveStatusFromTerms();

        if ($this->status != $newStatus) {
            $this->withoutTimestamps(
                fn () => $this->updateQuietly([
                    'status' => $newStatus,
                ])
            );
        }
    }

    /**
     * Recalculate and persist this session's code from its year and mode.
     * Can be called immediately after creation — no terms required.
     */
    public function syncCode(): void
    {
        $newCode = $this->generateCode();

        if ($this->code !== $newCode) {
            $this->withoutTimestamps(
                fn () => $this->updateQuietly(['code' => $newCode])
            );
        }
    }

    /**
     * Derive the session code.
     * - Without batch (single-session schools): YYYY/(YYYY+1)  e.g. 2026/2027
     * - With batch (multiple-session schools):  YYYY/Batch    e.g. 2026/A
     */
    private function generateCode(): string
    {
        if ($this->batch) {
            return $this->year.'/'.$this->batch;
        }

        return $this->year.'/'.($this->year + 1);
    }

    /**
     * Derive the session's status based on the date span of its terms.
     */
    public function deriveStatusFromTerms(): TermStatus
    {
        $startDate = $this->terms()->min('start_date');
        $endDate = $this->terms()->max('end_date');

        if (! $startDate || ! $endDate) {
            return $this->status;
        }

        return match (true) {
            now()->toDateString() < $startDate => TermStatus::UPCOMING,
            now()->toDateString() > $endDate => TermStatus::COMPLETED,
            default => TermStatus::ACTIVE,
        };
    }

    protected static function newFactory(): AcademicSessionFactory
    {
        return AcademicSessionFactory::new();
    }
}
