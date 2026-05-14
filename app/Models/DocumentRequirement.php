<?php

namespace App\Models;

use App\Concerns\HasUuids;
use App\Enums\DocumentCategory;
use App\Policies\DocumentRequirementPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UsePolicy(DocumentRequirementPolicy::class)]
class DocumentRequirement extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'category'       => DocumentCategory::class,
            'is_required'    => 'boolean',
            'allow_multiple' => 'boolean',
            'is_active'      => 'boolean',
            'sort_order'     => 'integer',
            'max_size_kb'    => 'integer',
            'accepted_types' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ────────────────────────────────────────────

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeRequired(Builder $query): void
    {
        $query->where('is_required', true);
    }

    public function scopeForModel(Builder $query, string $modelClass): void
    {
        $query->where('documentable_type', $modelClass);
    }

    /**
     * Returns the fully-qualified class names of models that support document requirements.
     * Keep this in sync with DocumentRequirementController::registeredModelTypes().
     */
    public static function allowedDocumentableTypes(): array
    {
        return [
            \App\Modules\School\AdmissionManagement\Models\AdmissionApplication::class,
            \App\Modules\School\StaffManagement\Models\StaffProfile::class,
            \App\Modules\School\StudentManagement\Models\StudentProfile::class,
            \App\Modules\Universal\SupportManagement\Models\SupportTicket::class,
            \App\Modules\Universal\SupportManagement\Models\TicketReply::class,
        ];
    }
}
