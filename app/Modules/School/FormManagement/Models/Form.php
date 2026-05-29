<?php

namespace App\Modules\School\FormManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\School;
use App\Models\User;
use App\Modules\School\FormManagement\Enums\FormType;
use App\Modules\School\FormManagement\Concerns\HasFormSettings;
use App\Modules\School\FormManagement\Enums\FormStatus;
use App\Modules\School\FormManagement\Policies\FormPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(FormPolicy::class)]
class Form extends Model
{
    use HasFactory, SoftDeletes, HasUuids, HasFormSettings, HasStatusTracking;

    protected $guarded = [];

    protected $casts = [
        'form_type'                  => FormType::class,
        'status'                     => FormStatus::class,
        'settings'                   => 'array',
        'is_active'                  => 'boolean',
        'requires_authentication'    => 'boolean',
        'allow_multiple_submissions' => 'boolean',
        'send_email_notification'    => 'boolean',
        'required'                   => 'boolean',
        'max_submissions'            => 'integer',
        'opens_at'                   => "datetime:Y-m-d\\TH:i",
        'closes_at'                  => "datetime:Y-m-d\\TH:i",
        'status_at'                  => 'datetime',
        'created_at'                 => 'datetime:Y-m-d H:i:s',
        'updated_at'                 => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class, 'form_id')->orderBy('order');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'form_id');
    }

    public function isOpen(): bool
    {
        if (! $this->status->isActive()) {
            return false;
        }

        $now = now();

        if ($this->opens_at && $now->lt($this->opens_at)) {
            return false;
        }

        if ($this->closes_at && $now->gt($this->closes_at)) {
            return false;
        }

        if ($this->max_submissions && $this->submissions()->count() >= $this->max_submissions) {
            return false;
        }

        return true;
    }

    public function scopePublished($query)
    {
        return $query->whereIn('status', [
            FormStatus::ACTIVE,
            FormStatus::PUBLISHED,
        ]);
    }
}
