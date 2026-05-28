<?php

namespace App\Modules\School\LibraryManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\LibraryManagement\Enums\BookCategory;
use App\Modules\School\LibraryManagement\Enums\BookLanguage;
use App\Modules\School\LibraryManagement\Policies\BookPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(BookPolicy::class)]
class Book extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'genre'            => 'array',
            'language'         => BookLanguage::class,
            'category'         => BookCategory::class,
            'published_year'   => 'integer',
            'pages'            => 'integer',
            'is_active'        => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }

    public function hasExternalUrl(): bool
    {
        return ! empty($this->external_url);
    }
}
