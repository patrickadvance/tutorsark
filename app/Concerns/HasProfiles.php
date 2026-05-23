<?php

namespace App\Concerns;

use App\Models\Address;
use App\Models\Profile;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait HasProfiles
{
    /**
     * Get the user's saved addresses.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /**
     * Get the user's profile.
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * Get the user's staff profile.
     */
    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    /**
     * The student profile for this user.
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * Guardian records where this user is the guardian.
     */
    public function guardianships(): HasMany
    {
        return $this->hasMany(Guardian::class, 'guardian_id');
    }

    /**
     * Guardian records where this user is the student.
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class, 'student_id');
    }
}
