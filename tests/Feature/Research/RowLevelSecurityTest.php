<?php

/**
 * E1 (database level) — PostgreSQL Row-Level Security tenant isolation.
 *
 * Every query here goes through the query builder (DB::table) so Eloquent tenant scopes are
 * NOT involved: the database alone must enforce isolation under the restricted runtime role.
 *
 * Requires PostgreSQL. Run with:
 *   php artisan test --compact --configuration=phpunit.pgsql.xml tests/Feature/Research
 */

use App\Models\School;
use App\Support\Tenancy\RowLevelSecurity;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Row-Level Security tests require the pgsql connection.');
    }

    $this->seed(PermissionSeeder::class);

    $this->rls = app(RowLevelSecurity::class);

    $this->schoolA = School::factory()->create();
    $this->schoolB = School::factory()->create();

    $this->departmentA = insertDepartment($this->schoolA->id, 'RLS Dept A');
    $this->departmentB = insertDepartment($this->schoolB->id, 'RLS Dept B');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

function insertDepartment(int $schoolId, string $name): int
{
    return DB::table('departments')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'school_id' => $schoolId,
        'name' => $name,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('protects every tenant table with an enabled policy', function () {
    $status = $this->rls->status();

    expect($status)->not->toBeEmpty()
        ->and(collect($status)->reject(fn (array $row) => $row['rls_enabled'] && $row['policy'])->pluck('table')->all())
        ->toBe([]);
});

it('runs tenant requests under the restricted role with the tenant id as context', function () {
    tenancy()->initialize($this->schoolA);

    expect($this->rls->sessionState())
        ->current_user->toBe($this->rls->role())
        ->tenant->toBe((string) $this->schoolA->id);

    $bypass = DB::selectOne('select rolbypassrls, rolsuper from pg_roles where rolname = current_user');

    expect($bypass->rolbypassrls)->toBeFalse()
        ->and($bypass->rolsuper)->toBeFalse();
});

it('only returns the current tenant rows even without application scopes', function () {
    tenancy()->initialize($this->schoolA);

    $schoolIds = DB::table('departments')->distinct()->pluck('school_id')->all();

    expect($schoolIds)->toBe([$this->schoolA->id])
        ->and(DB::table('departments')->where('id', $this->departmentB)->exists())->toBeFalse();
});

it('blocks direct object reads of another tenant by id', function () {
    tenancy()->initialize($this->schoolA);

    expect(DB::table('departments')->find($this->departmentB))->toBeNull()
        ->and(DB::table('departments')->where('school_id', $this->schoolB->id)->count())->toBe(0);
});

/**
 * Run a statement expected to fail inside a savepoint, so the PostgreSQL error does not
 * abort the surrounding RefreshDatabase transaction.
 */
function expectDatabaseRejection(Closure $statement, string $message = 'row-level security'): void
{
    expect(fn () => DB::transaction($statement))->toThrow(QueryException::class, $message);
}

it('rejects inserting rows for another tenant', function () {
    tenancy()->initialize($this->schoolA);

    expectDatabaseRejection(fn () => insertDepartment($this->schoolB->id, 'Injected'));
});

it('cannot update or delete another tenant rows', function () {
    tenancy()->initialize($this->schoolA);

    $updated = DB::table('departments')->where('id', $this->departmentB)->update(['name' => 'Tampered']);
    $deleted = DB::table('departments')->where('id', $this->departmentB)->delete();

    expect($updated)->toBe(0)->and($deleted)->toBe(0);

    tenancy()->end();

    expect(DB::table('departments')->where('id', $this->departmentB)->value('name'))->toBe('RLS Dept B');
});

it('rejects moving an own row into another tenant', function () {
    tenancy()->initialize($this->schoolA);

    expectDatabaseRejection(
        fn () => DB::table('departments')->where('id', $this->departmentA)->update(['school_id' => $this->schoolB->id])
    );
});

it('returns no tenant rows when the tenant context is missing', function () {
    DB::statement('SET ROLE '.$this->rls->role());

    expect(DB::table('departments')->count())->toBe(0);

    DB::statement('RESET ROLE');
});

it('returns no tenant rows when the tenant context is empty or forged as non-numeric', function () {
    DB::statement('SET ROLE '.$this->rls->role());
    DB::select("select set_config('app.current_school_id', '', false)");

    expect(DB::table('departments')->count())->toBe(0);

    DB::select("select set_config('app.current_school_id', '1 OR 1=1', false)");

    expectDatabaseRejection(fn () => DB::table('departments')->count(), 'invalid input syntax');

    DB::statement('RESET ROLE');
});

it('lets tenants read platform catalog rows but not modify them', function () {
    $catalogId = DB::table('grading_systems')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'school_id' => null,
        'is_system' => true,
        'name' => 'Platform Catalog',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    tenancy()->initialize($this->schoolA);

    expect(DB::table('grading_systems')->where('id', $catalogId)->exists())->toBeTrue();

    expectDatabaseRejection(fn () => DB::table('grading_systems')->where('id', $catalogId)->update(['name' => 'Hijacked']));
});

it('clears the role and tenant context when tenancy ends', function () {
    tenancy()->initialize($this->schoolA);
    tenancy()->end();

    expect($this->rls->sessionState())
        ->current_user->toBe($this->rls->sessionState()['session_user'])
        ->tenant->toBeNull();
});

it('does not restore a previous tenant context on reconnect once tenancy has ended', function () {
    tenancy()->initialize($this->schoolA);
    tenancy()->end();

    // Regression: a remembered tenant id used to be re-applied by the reconnect handler,
    // leaking a school's context into later, tenant-less work in the same process.
    event(new ConnectionEstablished(DB::connection()));

    expect($this->rls->sessionState())
        ->current_user->toBe($this->rls->sessionState()['session_user'])
        ->tenant->toBeNull();
});

it('does not carry tenant context over when switching tenants', function () {
    tenancy()->initialize($this->schoolA);
    tenancy()->initialize($this->schoolB);

    expect($this->rls->sessionState()['tenant'])->toBe((string) $this->schoolB->id)
        ->and(DB::table('departments')->where('id', $this->departmentA)->exists())->toBeFalse()
        ->and(DB::table('departments')->where('id', $this->departmentB)->exists())->toBeTrue();
});

it('re-applies the tenant context after a reconnect', function () {
    tenancy()->initialize($this->schoolA);

    // Simulate a fresh session (owner role, no tenant) followed by Laravel's reconnect event.
    DB::statement('RESET ROLE');
    DB::select("select set_config('app.current_school_id', '', false)");
    event(new ConnectionEstablished(DB::connection()));

    expect($this->rls->sessionState())
        ->current_user->toBe($this->rls->role())
        ->tenant->toBe((string) $this->schoolA->id);
});
