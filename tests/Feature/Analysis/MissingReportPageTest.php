<?php

use App\Enums\ReportPartType;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\AnalysisSample;

beforeEach(function () {
    $this->travelTo('2026-01-15 12:00:00');
});

const ALL_PARTS = ['payments', 'subjects', 'education_levels', 'new_students', 'leaving_students', 'on_leave_students'];

test('active branches that have not started a report are listed', function () {
    $sample = AnalysisSample::create();

    $this->actingAs(User::factory()->approver()->create())->get(route('missing-reports.index', ['period' => '2025-12']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analysis/missing-reports')
            ->where('period', '2025-12')
            ->where('branches.data', [[
                'id' => $sample->branches['CCC']->id,
                'code' => 'CCC',
                'name' => 'Branch CCC',
                'owner' => $sample->otherOwner->name,
                'state' => 'not_started',
                'report_id' => null,
                'missing_parts' => ALL_PARTS,
            ]]));
});

test('submitted reports and inactive branches are not missing', function () {
    AnalysisSample::create();

    $this->actingAs(User::factory()->admin()->create())->get(route('missing-reports.index', ['period' => '2026-01']))
        ->assertInertia(fn (Assert $page) => $page->where('branches.data', []));
});

test('drafts are listed with the parts that are missing', function () {
    $report = MonthlyReport::factory()->withPart(ReportPartType::Payments)->withPart(ReportPartType::Subjects)->create(['period' => '2026-01-01']);
    $complete = MonthlyReport::factory()->create(['period' => '2026-01-01', 'branch_id' => Branch::factory()->create(['code' => 'ZZZ'])]);
    $complete->parts()->createMany(array_map(fn (ReportPartType $type): array => [
        'type' => $type, 'source' => 'manual', 'user_id' => User::factory()->create()->id,
    ], ReportPartType::cases()));

    $this->actingAs(User::factory()->admin()->create())->get(route('missing-reports.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('period', '2026-01')
            ->where('branches.data.0.state', 'draft')
            ->where('branches.data.0.report_id', $report->id)
            ->where('branches.data.0.owner', null)
            ->where('branches.data.0.missing_parts', ['education_levels', 'new_students', 'leaving_students', 'on_leave_students'])
            ->where('branches.data.1.report_id', $complete->id)
            ->where('branches.data.1.missing_parts', []));
});

test('the list can be searched, filtered and sorted', function (array $query, array $codes) {
    $owner = User::factory()->owner()->create(['name' => 'Sari Dewi']);
    Branch::factory()->for($owner, 'owner')->create(['code' => 'AAA', 'name' => 'Zebra']);
    MonthlyReport::factory()->for(Branch::factory()->create(['code' => 'BBB', 'name' => 'Kemang']))->create(['period' => '2026-01-01']);

    $this->actingAs(User::factory()->admin()->create())->get(route('missing-reports.index', $query))
        ->assertInertia(fn (Assert $page) => $page->where('branches.data', fn ($branches) => $branches->pluck('code')->all() === $codes));
})->with([
    'everything' => [[], ['AAA', 'BBB']],
    'by name' => [['search' => 'keman'], ['BBB']],
    'by owner' => [['search' => 'sari'], ['AAA']],
    'not started' => [['filter' => ['state' => 'not_started']], ['AAA']],
    'drafts' => [['filter' => ['state' => 'draft']], ['BBB']],
    'sorted by name' => [['sort' => 'name'], ['BBB', 'AAA']],
]);

test('owners and branch users cannot open the list', function (User $user) {
    $this->actingAs($user)->get(route('missing-reports.index'))->assertForbidden();
})->with([
    'owner' => [fn () => User::factory()->owner()->create()],
    'branch user' => [fn () => User::factory()->branchUser()->create()],
]);

test('an unusable month falls back to the current one', function (mixed $period) {
    $this->actingAs(User::factory()->admin()->create())->get(route('missing-reports.index', ['period' => $period]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('period', '2026-01')->where('branches.data', []));
})->with(['2026-13', '2026-02', '2019-12', 'x', '2026-01-01', [['x']]]);

test('the number of queries does not grow with the number of branches', function () {
    $this->actingAs(User::factory()->admin()->create());
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('missing-reports.index'))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $addDrafts = fn (int $count) => MonthlyReport::factory()->count($count)->withPart(ReportPartType::Payments)
        ->state(fn (): array => ['branch_id' => Branch::factory()->for(User::factory()->owner(), 'owner')])
        ->create(['period' => '2026-01-01']);
    $addDrafts(2);
    $before = $countQueries();

    $addDrafts(6);

    expect($countQueries())->toBe($before);
});
