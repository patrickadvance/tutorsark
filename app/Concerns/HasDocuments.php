<?php

namespace App\Concerns;

use App\Models\Document;
use App\Models\DocumentRequirement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\Relation;

trait HasDocuments
{
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')
            ->orderBy('sort_order', 'asc')
            ->orderBy('created_at', 'asc');
    }

    /**
     * Return all active document requirements for this model class.
     */
    public static function documentRequirements(): Collection
    {
        return DocumentRequirement::forModel(Relation::getMorphAlias(static::class))
            ->active()
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();
    }
}
