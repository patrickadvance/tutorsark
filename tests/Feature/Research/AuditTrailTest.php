<?php

/**
 * Audit trail: completeness of data-change and security-event logging, read access,
 * tenant isolation and immutability.
 */

use App\Enums\SchoolRole;
use App\Models\AuditLog;
use App\Modules\School\AnnouncementManagement\Jobs\DeliverAnnouncementJob;
use App\Modules\School\AnnouncementManagement\Models\Announcement;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\RowLevelSecurity;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake([DeliverAnnouncementJob::class]);
    $this->seed(PermissionSeeder::class);

    $this->school = schoolWithDomain('alpha');
    $this->otherSchool = schoolWithDomain('beta');
    $this->admin = schoolMember($this->school, SchoolRole::SCHOOL_ADMIN);
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

function announcementPayload(string $title = 'Mid-term break'): array
{
    return ['title' => $title, 'body' => 'School closes on Friday.', 'type' => 'info', 'target_audience' => ['all']];
}

it('records who created a record, in which school and request', function () {
    $this->postJson(schoolApi($this->school, 'announcements'), announcementPayload(), ['Authorization' => 'Bearer '.apiToken($this->admin)])
        ->assertCreated();

    $entry = inSchool($this->school, fn () => AuditLog::query()->where('event', 'announcement.created')->sole());

    expect($entry->user_id)->toBe($this->admin->id)
        ->and($entry->school_id)->toBe($this->school->id)
        ->and($entry->auditable_type)->toBe((new Announcement)->getMorphClass())
        ->and($entry->new_values)->toMatchArray(['title' => 'Mid-term break'])
        ->and($entry->old_values)->toBeNull()
        ->and($entry->method)->toBe('POST')
        ->and($entry->request_id)->not->toBeNull();
});

it('records old and new values of updates and deletions', function () {
    $pupil = inSchool($this->school, fn () => AcademicStudent::factory()->create(['notes' => 'before']));

    inSchool($this->school, function () use ($pupil) {
        $pupil->update(['notes' => 'after']);
        $pupil->delete();
    });

    $entries = inSchool($this->school, fn () => AuditLog::query()
        ->where('auditable_type', $pupil->getMorphClass())
        ->where('auditable_id', $pupil->id)
        ->orderBy('id')
        ->get()
        ->keyBy('event'));

    expect($entries->keys()->all())->toContain('academic_student.created', 'academic_student.updated', 'academic_student.deleted')
        ->and($entries['academic_student.updated']->old_values)->toBe(['notes' => 'before'])
        ->and($entries['academic_student.updated']->new_values)->toBe(['notes' => 'after']);
});

it('never stores passwords or secrets', function () {
    $this->admin->update(['password' => bcrypt('new-secret'), 'name' => 'Renamed Admin']);

    $entry = AuditLog::query()->where('event', 'user.updated')->latest('id')->first();

    expect($entry->new_values)->toBe(['name' => 'Renamed Admin'])
        ->and(json_encode($entry->toArray()))->not->toContain('new-secret')->not->toContain('$2y$');
});

it('records API token issue and revocation without the token secret', function () {
    $token = apiToken($this->admin);

    $this->deleteJson(schoolApi($this->school, 'auth/token'), [], ['Authorization' => 'Bearer '.$token])->assertNoContent();

    // The token was issued centrally (no school) and revoked on the school domain; read the
    // whole trail from the central context (in-process requests leave tenancy initialised).
    tenancy()->end();

    $events = AuditLog::query()->whereIn('event', ['api_token.created', 'api_token.revoked'])->orderBy('id')->pluck('event')->all();

    expect($events)->toBe(['api_token.created', 'api_token.revoked'])
        ->and(AuditLog::query()->pluck('context')->toJson())->not->toContain(explode('|', $token)[1]);
});

it('records denied and unauthenticated API requests', function () {
    $pupil = schoolMember($this->school, SchoolRole::PUPIL);

    $this->postJson(schoolApi($this->school, 'announcements'), announcementPayload(), ['Authorization' => 'Bearer '.apiToken($pupil)])
        ->assertForbidden();

    app('auth')->forgetGuards();
    $this->getJson(schoolApi($this->school, 'me'), ['Authorization' => 'Bearer 1|forged'])->assertUnauthorized();

    $denied = inSchool($this->school, fn () => AuditLog::query()->where('event', 'access.denied')->sole());
    $unauthenticated = inSchool($this->school, fn () => AuditLog::query()->where('event', 'access.unauthenticated')->sole());

    expect($denied->user_id)->toBe($pupil->id)
        ->and($denied->context)->toMatchArray(['status' => 403, 'route' => 'school.api.v1.announcements.store'])
        ->and($unauthenticated->user_id)->toBeNull();
});

it('records login successes and failures', function () {
    event(new Login('web', $this->admin, false));
    event(new Failed('web', null, ['email' => 'nobody@example.com', 'password' => 'guess']));

    expect(AuditLog::query()->where('event', 'auth.login')->value('user_id'))->toBe($this->admin->id)
        ->and(AuditLog::query()->where('event', 'auth.failed')->value('context'))->toBe(['guard' => 'web', 'email' => 'nobody@example.com']);
});

it('lets the school admin read only their own school trail', function () {
    $this->postJson(schoolApi($this->otherSchool, 'announcements'), announcementPayload('Beta secret'), ['Authorization' => 'Bearer '.apiToken(schoolMember($this->otherSchool, SchoolRole::SCHOOL_ADMIN))])
        ->assertCreated();
    $this->postJson(schoolApi($this->school, 'announcements'), announcementPayload('Alpha news'), ['Authorization' => 'Bearer '.apiToken($this->admin)])
        ->assertCreated();

    $response = $this->getJson(schoolApi($this->school, 'audit-logs?event=announcement.*'), ['Authorization' => 'Bearer '.apiToken($this->admin)])
        ->assertOk();

    expect($response->json('data.*.new_values.title'))->toBe(['Alpha news']);
});

it('forbids non-admin roles from reading the trail', function (SchoolRole $role) {
    $this->getJson(schoolApi($this->school, 'audit-logs'), ['Authorization' => 'Bearer '.apiToken(schoolMember($this->school, $role))])
        ->assertForbidden();
})->with([SchoolRole::HEAD_TEACHER, SchoolRole::TEACHER, SchoolRole::PARENT, SchoolRole::PUPIL]);

it('refuses to modify or delete entries in the application', function () {
    $entry = app(AuditLogger::class)->record('test.event');

    expect(fn () => $entry->update(['event' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class);
});

it('prevents the runtime database role from rewriting or deleting entries', function () {
    $entry = inSchool($this->school, fn () => app(AuditLogger::class)->record('test.event'));

    tenancy()->initialize($this->school);

    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->where('id', $entry->id)->update(['event' => 'tampered'])))
        ->toThrow(QueryException::class, 'permission denied')
        ->and(fn () => DB::transaction(fn () => DB::table('audit_logs')->where('id', $entry->id)->delete()))
        ->toThrow(QueryException::class, 'permission denied');
})->skip(fn () => DB::connection()->getDriverName() !== 'pgsql', 'Requires PostgreSQL.');

it('hides platform-level entries from schools at the database level', function () {
    app(AuditLogger::class)->record('platform.event');

    tenancy()->initialize($this->school);

    expect(app(RowLevelSecurity::class)->sessionState()['current_user'])->toBe(config('tenancy.row_level_security.role'))
        ->and(DB::table('audit_logs')->where('event', 'platform.event')->exists())->toBeFalse();
})->skip(fn () => DB::connection()->getDriverName() !== 'pgsql', 'Requires PostgreSQL.');

it('logs class creation done inside a school', function () {
    $class = inSchool($this->school, fn () => AcademicClass::factory()->create());

    expect(inSchool($this->school, fn () => AuditLog::query()->where('event', 'academic_class.created')->where('auditable_id', $class->id)->exists()))->toBeTrue();
});
