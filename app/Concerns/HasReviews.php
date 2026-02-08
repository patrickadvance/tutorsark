<?php

namespace App\Concerns;

use App\Models\Review;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasReviews
{
    /**
     *  Reviews rating attribute of the model.
     */
    public function rating(): Attribute
    {
        return new Attribute(
            get : fn () => $this->reviews()->average('rating'),
        );
    }

    /**
     * Get all reviews for the model.
     */
    public function reviews()
    {
        return $this->morphMany(Review::class, 'reviewable');
    }
}
