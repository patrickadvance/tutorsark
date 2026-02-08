<?php

namespace App\Concerns;

use App\Models\Module;

trait HasModules
{
    /**
     * Model Modules
     */
    public function modules()
    {
        return $this->morphToMany(Module::class, 'modulable')->withTimestamps();
    }
}
