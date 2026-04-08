<?php

namespace App\Modules\School\SubjectManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\SubjectManagement\Policies\TextbookPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TextbookPolicy::class)]
class Textbook extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'is_active'  => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function allocations(): BelongsToMany
    {
        return $this->belongsToMany(
            SubjectAllocation::class,
            'subject_allocation_textbook',
            'textbook_id',
            'subject_allocation_id',
        )->withTimestamps();
    }

    public function hasExternalUrl(): bool
    {
        return ! empty($this->external_url);
    }
}
