<?php

namespace App\Modules\Universal\FormManagement\Concerns;

use App\Modules\Universal\FormManagement\Models\Form;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasForms
{
    /**
     * Get all forms belonging to this entity.
     */
    public function forms(): MorphMany
    {
        return $this->morphMany(Form::class, 'formable');
    }
}
