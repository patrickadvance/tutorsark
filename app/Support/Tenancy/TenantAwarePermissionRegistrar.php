<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Spatie permission registrar with one permission cache entry per school.
 *
 * Each school caches the permission and role definitions it can see under its own key
 * (see SpatiePermissionsBootstrapper), so switching tenants only swaps the key and drops
 * the in-memory collection; the cached entry itself survives between requests.
 *
 * Spatie forgets the cache under the current key whenever a definition changes. A change
 * made inside a school therefore invalidates only that school's entry, which is correct.
 * A change made outside any school (platform permissions, roles without a school) alters
 * definitions every school shares, so it must invalidate every school's entry as well.
 */
class TenantAwarePermissionRegistrar extends PermissionRegistrar
{
    private const TENANT_CACHE_KEY_PREFIX = 'spatie.permission.cache.tenant.';

    private bool $schoolsTableExists = false;

    public static function tenantCacheKey(int|string $schoolId): string
    {
        return self::TENANT_CACHE_KEY_PREFIX.$schoolId;
    }

    public function centralCacheKey(): string
    {
        return (string) config('permission.cache.key');
    }

    public function forgetCachedPermissions(): bool
    {
        $forgotten = parent::forgetCachedPermissions();

        if ($this->cacheKey === $this->centralCacheKey() && $this->schoolsTableExists()) {
            foreach (DB::table('schools')->pluck('id') as $schoolId) {
                $this->cache->forget(self::tenantCacheKey($schoolId));
            }
        }

        return $forgotten;
    }

    /**
     * Remembered once true: a missing table only happens before the first migration.
     */
    private function schoolsTableExists(): bool
    {
        return $this->schoolsTableExists = $this->schoolsTableExists || Schema::hasTable('schools');
    }
}
