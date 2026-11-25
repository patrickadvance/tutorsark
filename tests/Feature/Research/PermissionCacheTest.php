<?php

/**
 * Per-school Spatie permission cache.
 *
 * Each school's permission and role definitions are cached under its own key and kept
 * between requests (previously the cache was cleared on every tenant switch, so every
 * request reloaded all permissions, inflating E3 latency). Changes must still invalidate
 * the right entries: a change inside a school only that school's, a platform-level change
 * every school's.
 */

use App\Models\Permission;
use App\Models\Role;
use App\Models\School;
use App\Support\Tenancy\TenantAwarePermissionRegistrar;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->schoolA = School::factory()->create();
    $this->schoolB = School::factory()->create();
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

/**
 * Load the school's permission definitions in a fresh tenant context, as a request would.
 *
 * @return int queries made against the permissions table while loading
 */
function loadSchoolPermissions(School $school): int
{
    $queries = 0;

    DB::listen(function ($query) use (&$queries): void {
        if (str_contains($query->sql, '"permissions"')) {
            $queries++;
        }
    });

    tenancy()->initialize($school);
    app(PermissionRegistrar::class)->getPermissions();
    tenancy()->end();

    return $queries;
}

function hasSchoolPermissionCache(School $school): bool
{
    return Cache::has(TenantAwarePermissionRegistrar::tenantCacheKey($school->id));
}

it('keeps a school\'s cached permissions across tenant switches', function () {
    expect(loadSchoolPermissions($this->schoolA))->toBeGreaterThan(0);

    loadSchoolPermissions($this->schoolB);

    expect(hasSchoolPermissionCache($this->schoolA))->toBeTrue()
        ->and(loadSchoolPermissions($this->schoolA))->toBe(0);
});

it('scopes the registrar to the school while tenancy is active and restores it afterwards', function () {
    $registrar = app(PermissionRegistrar::class);

    tenancy()->initialize($this->schoolA);

    expect($registrar->cacheKey)->toBe(TenantAwarePermissionRegistrar::tenantCacheKey($this->schoolA->id))
        ->and($registrar->getPermissionsTeamId())->toBe($this->schoolA->id);

    tenancy()->end();

    expect($registrar->cacheKey)->toBe(config('permission.cache.key'))
        ->and($registrar->getPermissionsTeamId())->toBeNull();
});

it('invalidates only that school\'s cache when a school changes its roles', function () {
    loadSchoolPermissions($this->schoolA);
    loadSchoolPermissions($this->schoolB);

    tenancy()->initialize($this->schoolA);
    setPermissionsTeamId($this->schoolA->id);
    Role::create(['name' => 'Bursar Assistant', 'guard_name' => 'web', 'school_id' => $this->schoolA->id]);
    tenancy()->end();

    expect(hasSchoolPermissionCache($this->schoolA))->toBeFalse()
        ->and(hasSchoolPermissionCache($this->schoolB))->toBeTrue();
});

it('invalidates every school\'s cache when a platform-level permission changes', function () {
    loadSchoolPermissions($this->schoolA);
    loadSchoolPermissions($this->schoolB);

    Permission::create(['name' => 'research.cache-probe', 'guard_name' => 'web']);

    expect(hasSchoolPermissionCache($this->schoolA))->toBeFalse()
        ->and(hasSchoolPermissionCache($this->schoolB))->toBeFalse();
});
