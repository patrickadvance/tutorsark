<?php

namespace App\Modules\School\FormManagement\Concerns;

use App\Modules\School\FormManagement\Models\Form;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasForms
{
    /**
     * Get all forms belonging to this entity.
     */
    public function forms(): HasMany
    {
        return $this->hasMany(Form::class, 'school_id');
    }
}
