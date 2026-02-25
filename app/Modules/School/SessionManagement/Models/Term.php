<?php

namespace App\Modules\School\SessionManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\SessionManagement\Enums\TermStatusEnum;
use App\Modules\School\SessionManagement\Observers\TermObserver;
use App\Modules\School\SessionManagement\Policies\TermPolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TermPolicy::class)]
#[ObservedBy(TermObserver::class)]
class Term extends Model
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
        'position'   => 'integer',
        'start_date' => 'date:Y-m-d',
        'end_date'   => 'date:Y-m-d',
        'is_current' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Appended computed fields serialized to JSON.
     * @var array
     */
    protected $appends = ['status'];

    /**
     * Derive the term's lifecycle status from its start/end dates.
     * upcoming  — term hasn't started yet
     * ongoing   — term is currently in progress
     * completed — term has ended
     */
    public function getStatusAttribute(): TermStatusEnum
    {
        $today = now()->startOfDay();

        if ($today->lt($this->start_date)) {
            return TermStatusEnum::UPCOMING;
        }

        if ($today->lte($this->end_date)) {
            return TermStatusEnum::ONGOING;
        }

        return TermStatusEnum::COMPLETED;
    }

    /**
     * Route model binding uses UUID.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * The academic session this term belongs to.
     * @return BelongsTo<AcademicSession, Term>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    /**
     * Scope a query to only include current terms.
     * @param mixed $query
     */
    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    /**
     * Recalculate the position of every non-deleted term in a session,
     * ordered ascending by start_date. Positions are 1-based.
     * Call this after any create, update, or delete that may change start_date.
     */
    public static function reorderWithinSession(int $sessionId): void
    {
        static::query()
            ->where('academic_session_id', $sessionId)
            ->orderBy('start_date')
            ->each(function (self $term, int $index) {
                $term->withoutTimestamps(function () use ($term, $index) {
                    $term->update(['position' => $index + 1]);
                });
            });
    }

    /**
     * Set this term as current.
     * Promotes the parent session to current first (which deactivates other sessions
     * and their terms), then deactivates remaining terms in this session, then
     * activates this term. Everything runs in a single transaction.
     */
    public function makeCurrent(): void
    {
        DB::transaction(function () {
            $session = $this->session()->firstOrFail();

            // Promote parent session if needed.
            // session->makeCurrent() deactivates other sessions + their terms,
            // but does NOT touch terms belonging to this session.
            if (! $session->is_current) {
                $session->makeCurrent();
            }

            // Deactivate any other term within this session
            static::query()
                ->where('academic_session_id', $this->academic_session_id)
                ->where('id', '!=', $this->id)
                ->update(['is_current' => false]);

            // Activate this term
            $this->update(['is_current' => true]);
        });
    }
}
