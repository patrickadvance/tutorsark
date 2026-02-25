<?php

namespace App\Modules\School\SessionManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\SessionManagement\Policies\AcademicSessionPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AcademicSessionPolicy::class)]
class AcademicSession extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, HasUuids;

    /**
     * The attributes that are mass assignable.
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast to native types.
     * @var array
     */
    protected $casts = [
        'is_current' => 'boolean',
        'max_terms'  => 'integer',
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
     * @return HasMany<Term>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class, 'academic_session_id')->orderBy('position');
    }

    /**
     * The current term(s) in this session.
     * @return HasMany<Term>
     */
    public function currentTerm(): HasMany
    {
        return $this->hasMany(Term::class, 'academic_session_id')->where('is_current', true);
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
     * @param mixed $query
     */
    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    /**
     * Set this session as current, clearing all others (and their terms).
     * Wrapped in a transaction to guarantee atomicity.
     */
    public function makeCurrent(): void
    {
        DB::transaction(function () {
            // Deactivate every other session
            static::query()->where('id', '!=', $this->id)->update(['is_current' => false]);

            // Deactivate all terms that belong to other sessions
            // (uses direct FK column – faster than a whereHas subquery)
            Term::query()->where('academic_session_id', '!=', $this->id)->update(['is_current' => false]);

            // Activate this session
            $this->update(['is_current' => true]);
        });
    }
}
