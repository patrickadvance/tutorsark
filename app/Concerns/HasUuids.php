<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids as workableUuids;

trait HasUuids
{
    use workableUuids;

    /**
     * Get the columns that should receive a unique identifier.
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }
}
