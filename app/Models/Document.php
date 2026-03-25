<?php

namespace App\Models;

use App\Concerns\HasUuids;
use App\Enums\DocumentCategory;
use App\Enums\DocumentVisibility;
use App\Policies\DocumentPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[UsePolicy(DocumentPolicy::class)]
class Document extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'category'   => DocumentCategory::class,
            'visibility' => DocumentVisibility::class,
            'is_active'  => 'boolean',
            'size'       => 'integer',
            'sort_order' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ────────────────────────────────────────────

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(DocumentRequirement::class, 'document_requirement_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // ── Accessors ────────────────────────────────────────────────

    public function humanSize(): Attribute
    {
        return Attribute::get(function () {
            $bytes = $this->size;
            if ($bytes < 1024) return "{$bytes} B";
            if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
            return round($bytes / 1048576, 2) . ' MB';
        });
    }

    public function storagePath(): Attribute
    {
        return Attribute::get(fn () => Storage::disk($this->disk)->path($this->path));
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeForRequirement(Builder $query, int $requirementId): void
    {
        $query->where('document_requirement_id', $requirementId);
    }

    public function scopeOfCategory(Builder $query, DocumentCategory $category): void
    {
        $query->where('category', $category->value);
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('visibility', '!=', DocumentVisibility::PRIVATE->value);
    }
}
