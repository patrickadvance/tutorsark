<?php

namespace App\Bootstrappers;

use App\Modules\School\SystemSettings\Support\SchoolConfigurationSchema;
use Illuminate\Support\Facades\Config;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

class SchoolConfigurationBootstrapper implements TenancyBootstrapper
{
    /** Original config/school.php values, captured before tenant overrides. */
    private array $original = [];

    public function bootstrap(Tenant $tenant): void
    {
        $keys     = SchoolConfigurationSchema::configurationKeys();
        $defaults = SchoolConfigurationSchema::configurationDefaults();
        $stored   = $tenant->getConfigurations($keys);

        // Merge: config-file defaults ← stored DB values (nulls discarded)
        $resolved = array_merge($defaults, array_filter($stored, fn ($v) => $v !== null));

        foreach ($resolved as $key => $value) {
            // Key is already the full config path, e.g. 'school.notification.email'
            $this->original[$key] = Config::get($key);
            Config::set($key, $value);
        }
    }

    public function revert(): void
    {
        foreach ($this->original as $configKey => $value) {
            Config::set($configKey, $value);
        }

        $this->original = [];
    }
}
