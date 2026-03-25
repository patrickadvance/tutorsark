<?php

namespace App\Actions\Documents;

use App\Models\Document;

class UpdateDocument
{
    public function handle(Document $document, array $attributes): Document
    {
        $fillable = array_intersect_key($attributes, array_flip([
            'name',
            'description',
            'category',
            'visibility',
            'is_active',
            'sort_order',
            'expires_at',
        ]));

        $document->update($fillable);

        return $document->fresh();
    }
}
