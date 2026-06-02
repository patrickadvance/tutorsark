<?php

use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;

it('records a platform role assignment timeline with nullable school_id', function () {
    $actor = User::factory()->create();
    $target = User::factory()->create();

    $role = Role::query()->create([
        'name' => 'platform-support',
        'guard_name' => 'web',
        'school_id' => null,
    ]);

    Auth::setUser($actor);
    setPermissionsTeamId(null);

    event(new RoleAttachedEvent($target, [$role->id]));

    $assignment = RoleAssignment::query()
        ->where('role_id', $role->id)
        ->where('model_type', $target->getMorphClass())
        ->where('model_id', $target->id)
        ->where('school_id', '=', null)
        ->where('end_at', '=', null)
        ->first();

    expect($assignment)->not->toBeNull();
    expect($assignment->assigned_by)->toBe($actor->id);
    expect($assignment->start_at)->not->toBeNull();

    event(new RoleDetachedEvent($target, [$role->id]));

    $assignment = RoleAssignment::query()
        ->where('id', $assignment?->id)
        ->first();

    expect($assignment->ended_by)->toBe($actor->id);
    expect($assignment->end_at)->not->toBeNull();
});

it('records school-scoped role assignment using active permissions team id', function () {
    $actor = User::factory()->create();
    $target = User::factory()->create();
    $schoolId = DB::table('schools')->insertGetId([
        'uuid' => (string) str()->uuid(),
        'name' => 'Test School',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $role = Role::query()->create([
        'name' => 'school-staff',
        'guard_name' => 'web',
        'school_id' => $schoolId,
    ]);

    Auth::setUser($actor);
    setPermissionsTeamId($schoolId);

    event(new RoleAttachedEvent($target, [$role->id]));

    $assignment = RoleAssignment::query()
        ->where('role_id', $role->id)
        ->where('model_type', $target->getMorphClass())
        ->where('model_id', $target->id)
        ->where('school_id', $schoolId)
        ->where('end_at', '=', null)
        ->first();

    expect($assignment)->not->toBeNull();
    expect($assignment->assigned_by)->toBe($actor->id);
});
