<?php

namespace App\Concerns;

use App\Models\School;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasSchools
{
    /**
     * Get the schools associated with the model.
     */
    public function schools(): MorphToMany
    {
        return $this->morphToMany(School::class, 'schoolable')->withPivot('is_active')->withTimestamps();
    }

    /**
     * Attach the current school (tenant) to this model.
     */
    public function attachCurrentSchool(): void
    {
        // Check if we're in a tenant context
        if (tenancy()->initialized) {
            if ($this->schools()->where('schools.id', tenant('id'))->exists()) {
                return; // Already attached to the current school
            }

            tenant()->users()->syncWithoutDetaching([$this->id]);
        } elseif ($this->current_school_id && ! $this->schools()->where('schools.id', $this->current_school_id)->exists()) {
            $this->schools()->attach($this->current_school_id);
        }
    }

    /**
     * Check if this model is attached to the current school (tenant).
     */
    public function belongsToCurrentSchool(): bool
    {
        if (tenancy()->initialized) {
            $currentSchoolId = tenant('id');

            return $currentSchoolId && $this->schools()->where('schools.id', $currentSchoolId)->exists();
        }

        return false;
    }
}
