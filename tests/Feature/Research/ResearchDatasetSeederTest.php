<?php

/**
 * Synthetic dataset generator (proposal §7): shape, isolation and usability of the data.
 */

use App\Models\School;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $this->artisan('research:seed', [
        '--schools' => 2,
        '--pupils' => 20,
        '--teachers' => 3,
        '--parents' => 5,
        '--classes' => 3,
        '--subjects' => 2,
        '--days' => 3,
        '--prefix' => 'rs',
        '--tokens' => true,
    ])->assertSuccessful();

    $this->manifest = json_decode(Storage::disk('local')->get('research/dataset-rs.json'), true);
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('creates the requested schools with their own domains', function () {
    expect($this->manifest['schools'])->toHaveCount(2)
        ->and(collect($this->manifest['schools'])->pluck('domain')->all())
        ->toBe(['rs-001.'.config('app.domain'), 'rs-002.'.config('app.domain')]);
});

it('generates the configured volumes per school', function () {
    $schoolId = $this->manifest['schools'][0]['school_id'];
    $expectedScores = DB::table('academic_students as s')
        ->join('score_types as t', 't.academic_class_id', '=', 's.academic_class_id')
        ->where('s.school_id', $schoolId)
        ->count() * 2;

    expect(DB::table('academic_students')->where('school_id', $schoolId)->count())->toBe(20)
        ->and(DB::table('attendances')->where('school_id', $schoolId)->count())->toBe(20 * 3)
        ->and($expectedScores)->toBeGreaterThan(0)
        ->and(DB::table('scores')->where('school_id', $schoolId)->count())->toBe($expectedScores)
        ->and(DB::table('invoices')->where('school_id', $schoolId)->count())->toBe(20)
        ->and(DB::table('invoice_items')->where('school_id', $schoolId)->count())->toBe(20)
        ->and(DB::table('academic_classes')->where('school_id', $schoolId)->count())->toBe(3)
        ->and(DB::table('schoolables')->where('school_id', $schoolId)->count())->toBe(1 + 1 + 3 + 20 + 5);
});

it('keeps every generated row inside its own school', function () {
    [$first, $second] = collect($this->manifest['schools'])->pluck('school_id')->all();

    $crossLinked = DB::table('academic_students as s')
        ->join('academic_classes as c', 'c.id', '=', 's.academic_class_id')
        ->whereColumn('s.school_id', '!=', 'c.school_id')
        ->count();

    expect($crossLinked)->toBe(0)
        ->and(DB::table('scores')->whereIn('school_id', [$first, $second])->distinct()->count('school_id'))->toBe(2);
});

it('writes working accounts and tokens for every proposal role', function () {
    $school = $this->manifest['schools'][0];

    expect(array_keys($school['accounts']))->toBe(['school-admin', 'head-teacher', 'teacher', 'parent', 'pupil']);

    $class = $school['classes'][0];
    $teacherHeaders = ['Authorization' => 'Bearer '.$school['accounts']['teacher']['token']];

    $this->getJson($school['base_url'].'/me', $teacherHeaders)->assertOk()->assertJsonPath('data.roles', ['teacher']);
    $this->getJson($school['base_url'].'/pupils?class='.$class['uuid'], $teacherHeaders)
        ->assertOk()
        ->assertJsonCount(count($class['pupil_ids']), 'data');

    app('auth')->forgetGuards();
    $this->getJson($school['base_url'].'/invoices', ['Authorization' => 'Bearer '.$school['accounts']['pupil']['token']])
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('gives every account the role it is listed under', function () {
    foreach ($this->manifest['schools'][0]['accounts'] as $role => $account) {
        app('auth')->forgetGuards();

        // The school admin also joins the staff department (as on registration), hence toContain.
        $roles = $this->getJson($this->manifest['schools'][0]['base_url'].'/me', ['Authorization' => 'Bearer '.$account['token']])
            ->assertOk()
            ->json('data.roles');

        expect($roles)->toContain($role);
    }
});

it('can regenerate the dataset from scratch', function () {
    $this->artisan('research:seed', ['--schools' => 1, '--pupils' => 5, '--teachers' => 1, '--parents' => 1, '--classes' => 1, '--subjects' => 1, '--days' => 1, '--prefix' => 'rs', '--fresh' => true])
        ->assertSuccessful();

    expect(School::query()->count())->toBe(1)
        ->and(DB::table('users')->where('email', 'like', '%@rs-%.test')->where('email', 'like', 'pupil%')->count())->toBe(5);
});
