<?php

use App\Enums\ReportStep;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\OldData\OldDatabase;
use App\Support\OldData\OldDataException;
use Illuminate\Database\Events\QueryExecuted;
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
    $this->artisan('old-data:import')->expectsOutputToContain('Every report is the same as in the old app.')->assertSuccessful();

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

test('a difference stops the import and keeps nothing', function () {
    $isChanged = false;
    DB::listen(function (QueryExecuted $query) use (&$isChanged): void {
        if (! $isChanged && str_starts_with($query->sql, 'insert into "report_education_counts"')) {
            $isChanged = true;
            DB::table('monthly_reports')->where('id', 101)->update(['new_students_count' => 99]);
        }
    });

    $this->artisan('old-data:import')->expectsOutputToContain('AAA 2024-03')->assertFailed();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('monthly_reports', 0);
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
