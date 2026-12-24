<?php

use App\Enums\ReportStep;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\OldData\OldDatabase;
use App\Support\OldData\OldDataException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\OldDataSample;

const QUESTION = 'Remove 4 users, 2 branches and 1 report, with every change made since the last import, and copy them again?';

beforeEach(function () {
    $this->travelTo('2026-12-24 05:00:00');
    Storage::fake('local');
    $this->sample = OldDataSample::create();
});

test('the command copies the data and proves it', function () {
    $this->artisan('old-data:import')
        ->expectsOutputToContain('Every report is the same as in the old app.')
        ->expectsOutputToContain('1500000.50')
        ->assertSuccessful();

    $report = Storage::disk('local')->get('old-data-report.md');

    expect(MonthlyReport::query()->count())->toBe(1)
        ->and($report)->toContain('| 2024 | Course revenue | 1500000.50 | 1500000.50 |', '| 2024 | Active students | 10 | 10 |')
        ->and($report)->not->toContain('Secret Payer')
        ->and(mb_strtolower($report))->not->toContain('@example.com', 'old-hash');
});

test('the report warns about the well-known starting password', function (string $password, bool $warns) {
    config(['reports.old_data_password' => $password]);

    $this->artisan('old-data:import')->assertSuccessful();
    $report = (string) Storage::disk('local')->get('old-data-report.md');

    expect(str_contains($report, 'OLD_DATA_PASSWORD'))->toBe($warns)->and($report)->not->toContain('Another-1');
})->with([['password', true], ['Another-1', false]]);

test('a check keeps nothing', function () {
    $this->artisan('old-data:import', ['--check' => true])->expectsOutputToContain('Nothing was kept')->assertSuccessful();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('monthly_reports', 0);
    Storage::disk('local')->assertExists('old-data-report.md');
});

test('an app with data is refused', function (Closure $create) {
    $create();
    $users = User::query()->count();

    $this->artisan('old-data:import')->expectsOutputToContain('not empty')->assertFailed();
    $this->artisan('old-data:import', ['--check' => true])->assertFailed();

    expect(User::query()->count())->toBe($users);
})->with([
    'user' => [fn () => User::factory()->create()],
    'branch' => [fn () => Branch::factory()->create()],
    'report' => [fn () => MonthlyReport::factory()->create()],
]);

test('an earlier import can be replaced', function () {
    $this->artisan('old-data:import')->assertSuccessful();
    $before = MonthlyReport::query()->with(['payments:monthly_report_id,type,amount', 'parts:monthly_report_id,type'])->get()->toArray();
    User::query()->whereKey(4)->update(['name' => 'Changed']);

    $this->artisan('old-data:import', ['--replace' => true])->expectsConfirmation(QUESTION, 'no')->assertFailed();
    expect(User::query()->findOrFail(4)->name)->toBe('Changed');

    $this->artisan('old-data:import', ['--replace' => true])->expectsConfirmation(QUESTION, 'yes')->assertSuccessful();
    expect(MonthlyReport::query()->with(['payments:monthly_report_id,type,amount', 'parts:monthly_report_id,type'])->get()->toArray())->toEqual($before)
        ->and(User::query()->findOrFail(4)->name)->toBe('Person 4');
});

test('work done in the new app is never replaced', function (Closure $work) {
    $this->artisan('old-data:import')->assertSuccessful();
    $work(MonthlyReport::query()->sole());
    $reports = MonthlyReport::query()->count();

    $this->artisan('old-data:import', ['--replace' => true])->expectsOutputToContain('worked on reports')->assertFailed();

    expect(MonthlyReport::query()->count())->toBe($reports);
})->with([
    'a step' => [fn (MonthlyReport $report) => $report->events()->create(['step' => ReportStep::Reopen, 'user_id' => 3, 'note' => 'Check'])],
    'a new file' => [fn (MonthlyReport $report) => $report->parts()->first()?->update(['source' => 'uploaded'])],
    'an edited payment' => [fn (MonthlyReport $report) => $report->parts()->first()?->forceFill(['edited_by' => 4, 'edited_at' => now()])->save()],
    'a new report' => [fn (MonthlyReport $report) => MonthlyReport::factory()->create(['branch_id' => $report->branch_id])],
]);

test('a difference stops the import and keeps nothing', function (Closure $change) {
    $isChanged = false;
    DB::listen(function (QueryExecuted $query) use (&$isChanged, $change): void {
        if (! $isChanged && str_starts_with($query->sql, 'insert into "report_education_counts"')) {
            $isChanged = true;
            $change();
        }
    });

    $this->artisan('old-data:import')->expectsOutputToContain('AAA 2024-03')->assertFailed();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('monthly_reports', 0);
})->with([
    'figure' => [fn () => DB::table('monthly_reports')->update(['new_students_count' => 99])],
    'month' => [fn () => DB::table('monthly_reports')->update(['period' => '2024-02-01'])],
    'submitter' => [fn () => DB::table('monthly_reports')->update(['submitted_by' => 1])],
    'approver' => [fn () => DB::table('monthly_reports')->update(['approved_by' => 1])],
    'time of approval' => [fn () => DB::table('monthly_reports')->update(['approved_at' => '2024-04-05 13:00:00'])],
    'subject' => [fn () => DB::table('report_subject_counts')->where('subject_id', 1)->update(['subject_id' => 3])],
    'education level' => [fn () => DB::table('report_education_counts')->where('education_level_id', 1)->delete()],
]);

test('a report that is read wrongly is noticed by the totals of the old database', function () {
    $this->sample->addSummary(102, '2025', '04');
    $summaries = OldDatabase::open()->summaries();
    $totals = OldDatabase::open()->totalsPerYear();

    expect($summaries)->toHaveCount(2)
        ->and(array_map(fn (array $year) => Arr::only($year, ['reports', 'approved', 'course_revenue']), $totals))->toBe([
            '2024' => ['reports' => '1', 'approved' => '1', 'course_revenue' => '1500000.50'],
            '2025' => ['reports' => '1', 'approved' => '1', 'course_revenue' => '1500000.50'],
        ]);
});

test('totals that differ from the old database stop the import', function () {
    $this->sample->addSummary(102, ' 2024', '04');
    $this->sample->old->table('summary')->where('id', 102)->update(['status' => 2]);

    $this->artisan('old-data:import')->expectsOutputToContain('Approved reports of 2024')->assertFailed();

    $this->assertDatabaseCount('monthly_reports', 0);
});

test('a failed import leaves no report of an earlier run', function () {
    $this->artisan('old-data:import', ['--check' => true])->assertSuccessful();
    expect(Storage::disk('local')->get('old-data-report.md'))->toContain('This was a check', '2026-12-24 12:00');
    $this->sample->addUser(5, 'aneh', ['level_id' => 9]);

    $this->artisan('old-data:import')->assertFailed();

    Storage::disk('local')->assertMissing('old-data-report.md');
});

test('a report that cannot be saved is shown instead', function () {
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('delete')->andReturn(true);
    $disk->shouldReceive('put')->andReturn(false);
    Storage::set('local', $disk);

    $this->artisan('old-data:import')
        ->expectsOutputToContain('could not be saved')
        ->expectsOutputToContain('# Import of the old data')
        ->assertSuccessful();
});

test('the old database is read in Indonesian time', function () {
    $connections = require config_path('database.php');

    expect($connections['connections']['old']['timezone'])->toBe('+07:00');
});

test('an incomplete export is refused', function () {
    $this->sample->old->getSchemaBuilder()->drop('summary');
    $this->sample->old->getSchemaBuilder()->drop('users');

    expect(fn () => OldDatabase::open())->toThrow(OldDataException::class, 'summary, users');
});

test('a database that cannot be reached is explained', function () {
    config(['database.connections.old' => ['driver' => 'sqlite', 'database' => '/nowhere/old.sqlite', 'prefix' => '']]);
    DB::purge('old');

    $this->artisan('old-data:import')->expectsOutputToContain('OLD_DB')->assertFailed();
});

test('the old database stays as it was', function () {
    $counts = fn () => collect($this->sample->old->getSchemaBuilder()->getTableListing())
        ->mapWithKeys(fn (string $table) => [$table => $this->sample->old->table($table)->get()->toJson()])->all();
    $before = $counts();

    $this->artisan('old-data:import')->assertSuccessful();

    expect($counts())->toBe($before);
});
