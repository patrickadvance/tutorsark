<?php

namespace App\Models;

use App\Concerns\HasConfigurations;
use App\Concerns\HasReviews;
use App\Concerns\HasRoleHolders;
use App\Concerns\HasUuids;
use App\Concerns\Subscribable;
use App\Enums\SchoolRole;
use App\Modules\School\FormManagement\Concerns\HasForms;
use App\Modules\School\SystemSettings\Concerns\HasWeatherReports;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Pennant\Concerns\HasFeatures;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Concerns\HasScopedValidationRules;
use Stancl\Tenancy\Database\Concerns\MaintenanceMode;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class School extends BaseTenant implements TenantWithDatabase
{
    /** @use HasFactory<SchoolFactory> */
    use HasConfigurations,
        HasDatabase,
        HasDomains,
        HasFactory,
        HasFeatures,
        HasForms,
        HasReviews,
        HasRoleHolders,
        HasScopedValidationRules,
        HasUuids,
        HasWeatherReports,
        MaintenanceMode,
        SoftDeletes,
        Subscribable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'schools';

    /**
     * This is used to seed default models
     */
    public static function needed(): array
    {
        return [
            'amiable',
            'dayspring',
            'mission',
            'purespring',
        ];
    }

    /**
     *  Columns that won't be stored in the data JSON column.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'uuid',
            'school_admin_id',
            'name',
            'phone',
            'email',
            'address',
            'logo',
            'created_at',
            'updated_at',
            'deleted_at',
        ];
    }

    /**
     *  If you want to rename the data column,
     *  rename it in a migration and implement this method on your model:
     */
    public static function getDataColumn(): string
    {
        return 'data';
    }

    /**
     *  Use incrementing ids instead
     */
    public function getIncrementing()
    {
        return true;
    }

    /**
     * Get all school users
     */
    public function users(): MorphToMany
    {
        return $this->morphedByMany(User::class, 'schoolable')->withTimestamps();
    }

    /**
     * The current active Bursar.
     */
    public function bursar(): HasOneThrough
    {
        return $this->contextRoleHolder(SchoolRole::BURSAR);
    }

    /**
     * The current active Counselor.
     */
    public function counselor(): HasOneThrough
    {
        return $this->contextRoleHolder(SchoolRole::COUNSELOR);
    }

    /**
     * The current active Secretary.
     */
    public function secretary(): HasOneThrough
    {
        return $this->contextRoleHolder(SchoolRole::SECRETARY);
    }

    /**
     * School user SSO URL generator
     */
    public function ssoUrl(User $user): string
    {
        $payload = encrypt([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'school_id' => $this->id,
        ]);

        return 'https://'.$this->domains()->first()->domain.'/login/sso?payload='.$payload;
    }
}
