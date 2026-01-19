<?php

namespace App\Concerns;

use App\Models\Category;

trait HasCategories
{
    /**
     * Model Categories
     */
    public function categories()
    {
        return $this->morphToMany(Category::class, 'categorable')->withTimestamps();
    }
}
