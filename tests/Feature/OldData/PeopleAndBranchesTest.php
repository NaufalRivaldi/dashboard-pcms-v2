<?php

use App\Enums\Locale;
use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\EducationLevel;
use App\Models\Region;
use App\Models\Subject;
use App\Models\SubRegion;
use App\Models\User;
use App\Support\OldData\ImportOldData;
use App\Support\OldData\OldDataException;
use Illuminate\Support\Facades\Hash;
use Tests\Support\OldDataSample;

beforeEach(function () {
    $this->travelTo('2026-12-24 05:00:00');
    $this->sample = OldDataSample::create();
});

test('users keep their number, name and role', function () {
    app(ImportOldData::class)->handle();

    $user = User::query()->findOrFail(4);

    expect(User::query()->orderBy('id')->get()->map(fn (User $user) => $user->role)->all())
        ->toBe([UserRole::Admin, UserRole::Owner, UserRole::Approver, UserRole::BranchUser])
        ->and($user->name)->toBe('Person 4')
        ->and($user->username)->toBe('cabang.a')
        ->and($user->email)->toBe('person4@example.com')
        ->and($user->branch_id)->toBe(11)
        ->and($user->is_active)->toBeTrue()
        ->and($user->locale)->toBe(Locale::Indonesian)
        ->and($user->created_at?->toDateTimeString())->toBe('2022-01-02 03:04:05');
});

test('everyone starts with the same password and must change it', function (?string $setting, string $password) {
    config(['reports.old_data_password' => $setting ?? config('reports.old_data_password')]);

    app(ImportOldData::class)->handle();

    foreach (User::all() as $user) {
        expect(Hash::check($password, $user->password))->toBeTrue()
            ->and($user->must_change_password)->toBeTrue();
    }
})->with(['by default' => [null, 'password'], 'as set' => ['Another-1', 'Another-1']]);

test('usernames become small letters and stay unique', function () {
    $this->sample->addUser(5, 'Budi');
    $this->sample->addUser(6, 'budi');
    $this->sample->addUser(7, 'budi-2');

    $report = app(ImportOldData::class)->handle()->toMarkdown();

    expect(User::query()->whereKey([5, 6, 7])->orderBy('id')->pluck('username')->all())->toBe(['budi', 'budi-3', 'budi-2'])
        ->and($report)->toContain('Usernames written in small letters, capitals still work when logging in: 1', 'budi (user 6) is now budi-3')
        ->and($report)->not->toContain('user 5');
});

test('a branch user without a branch is copied and listed', function () {
    $this->sample->addUser(5, 'tanpa', ['cabang_id' => null]);

    expect(app(ImportOldData::class)->handle()->toMarkdown())->toContain('tanpa (user 5)')
        ->and(User::query()->findOrFail(5)->branch_id)->toBeNull();
});

test('branches keep their place in the organisation', function () {
    app(ImportOldData::class)->handle();

    $branch = Branch::query()->findOrFail(11);

    expect($branch->only(['code', 'name', 'owner_id', 'region_id', 'sub_region_id', 'latitude', 'longitude']))->toBe([
        'code' => 'AAA', 'name' => 'Branch AAA', 'owner_id' => 2, 'region_id' => 1, 'sub_region_id' => 7,
        'latitude' => '-6.2607000', 'longitude' => '106.8137000',
    ])->and($branch->is_active)->toBeTrue();
});

test('a position that means nothing becomes empty', function (?string $latitude, ?string $longitude) {
    $this->sample->old->table('cabang')->where('id', 12)->update(['latitude' => $latitude, 'longitude' => $longitude]);

    app(ImportOldData::class)->handle();

    expect(Branch::query()->findOrFail(12)->only(['latitude', 'longitude']))->toBe(['latitude' => null, 'longitude' => null]);
})->with([['0', '0'], [null, null], ['', ''], ['-6.2', 'unknown'], ['-6.2', null], ['95', '106.8']]);

test('subjects get the spellings that branches use', function () {
    app(ImportOldData::class)->handle();

    expect(Subject::query()->with('aliases')->orderBy('id')->get()->mapWithKeys(
        fn (Subject $subject) => [$subject->name => $subject->aliases->pluck('name')->all()],
    )->all())->toBe(['DRUM' => [], 'VOCAL' => ['VOKAL'], 'TEORI MUSIC' => ['TEORI MUSIK'], 'SAXOPHONE' => ['SASOPHONE']])
        ->and(EducationLevel::query()->orderBy('sort_order')->get(['id', 'name', 'color'])->toArray())->toBe([
            ['id' => 1, 'name' => 'TK', 'color' => null],
            ['id' => 2, 'name' => 'SD', 'color' => '#ff2e2e'],
        ]);
});

test('subjects with the same name become one', function () {
    $this->sample->add('materi', ['id' => 9, 'nama' => 'drum ']);
    $this->sample->add('summary_sa_materi', ['summary_id' => 101, 'materi_id' => 9, 'jumlah' => 5]);
    $this->sample->old->table('summary')->where('id', 101)->update(['siswa_aktif' => 15]);

    $report = app(ImportOldData::class)->handle()->toMarkdown();

    $this->assertDatabaseHas('report_subject_counts', ['monthly_report_id' => 101, 'subject_id' => 1, 'students_count' => 11]);
    expect(Subject::query()->count())->toBe(4)->and($report)->toContain('DRUM (9) joined 1');
});

test('subjects that become one are active when one of them is', function () {
    $this->sample->old->table('materi')->where('id', 1)->update(['status' => 0]);
    $this->sample->add('materi', ['id' => 9, 'nama' => 'DRUM']);

    app(ImportOldData::class)->handle();

    expect(Subject::query()->findOrFail(1)->is_active)->toBeTrue();
});

test('records deleted in the old app are copied as inactive and listed', function () {
    foreach (['wilayah' => 1, 'sub_wilayah' => 7, 'cabang' => 11, 'materi' => 1] as $table => $id) {
        $this->sample->old->table($table)->where('id', $id)->update(['deleted_at' => '2026-01-01 00:00:00']);
    }

    $report = app(ImportOldData::class)->handle()->toMarkdown();

    expect(Region::query()->findOrFail(1)->is_active)->toBeFalse()
        ->and(SubRegion::query()->findOrFail(7)->is_active)->toBeFalse()
        ->and(Branch::query()->findOrFail(11)->is_active)->toBeFalse()
        ->and(Subject::query()->findOrFail(1)->is_active)->toBeFalse()
        ->and($report)->toContain('Deleted in the old app, copied as inactive: 4', 'region 1', 'sub-region 7', 'branch 11', 'subject 1');
});

test('a starting password that is too short stops the import', function (string $password) {
    config(['reports.old_data_password' => $password]);

    expect(fn () => app(ImportOldData::class)->handle())->toThrow(OldDataException::class, 'OLD_DATA_PASSWORD');
    $this->assertDatabaseCount('users', 0);
})->with(['', '        ', 'short']);

test('new records get numbers after the copied ones', function () {
    app(ImportOldData::class)->handle();

    expect(User::factory()->create()->id)->toBeGreaterThan(4)
        ->and(Branch::factory()->create()->id)->toBeGreaterThan(12)
        ->and(Region::factory()->create()->id)->toBeGreaterThan(1)
        ->and(Subject::factory()->create()->id)->toBeGreaterThan(4)
        ->and(EducationLevel::factory()->create()->id)->toBeGreaterThan(2);
});

test('something unknown stops the import', function (Closure $change, string $message) {
    $change($this->sample);

    expect(fn () => app(ImportOldData::class)->handle())->toThrow(OldDataException::class, $message);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('regions', 0);
})->with([
    'role' => [fn (OldDataSample $sample) => $sample->addUser(5, 'aneh', ['level_id' => 9]), 'user 5'],
    'branch of a user' => [fn (OldDataSample $sample) => $sample->addUser(5, 'aneh', ['cabang_id' => 99]), 'user 5'],
    'owner of a branch' => [fn (OldDataSample $sample) => $sample->old->table('cabang')->where('id', 12)->update(['user_id' => 99]), 'BBB'],
    'region of a branch' => [fn (OldDataSample $sample) => $sample->old->table('cabang')->where('id', 12)->update(['wilayah_id' => 99]), 'BBB'],
    'email used twice' => [fn (OldDataSample $sample) => $sample->addUser(5, 'aneh', ['email' => 'PERSON4@example.com']), 'user 5'],
    'code that is too long' => [fn (OldDataSample $sample) => $sample->old->table('cabang')->where('id', 12)->update(['kode' => str_repeat('B', 21)]), 'branch 12'],
    'branch code used twice' => [fn (OldDataSample $sample) => $sample->old->table('cabang')->where('id', 12)->update(['kode' => 'AAA ']), 'branch 12'],
    'region code used twice' => [fn (OldDataSample $sample) => $sample->add('wilayah', ['id' => 2, 'kode' => '01 ', 'nama' => 'Other']), 'region 2'],
    'education level used twice' => [fn (OldDataSample $sample) => $sample->add('pendidikan', ['id' => 3, 'nama' => 'sd']), 'education level 3'],
    'education level that is too long' => [fn (OldDataSample $sample) => $sample->add('pendidikan', ['id' => 3, 'nama' => str_repeat('S', 101)]), 'education level 3'],
]);
