<?php

use App\Enums\ReportStep;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\AnalysisSample;

beforeEach(function () {
    $this->travelTo('2026-01-15 12:00:00');
});

test('the figures are those of the last finished month', function () {
    AnalysisSample::create();

    $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('period', '2025-12')
            ->has('trend', 12)
            ->where('trend.0.period', '2025-01')
            ->where('trend.10.total', '9300000.00')
            ->where('trend.11.period', '2025-12')
            ->where('trend.11.total', '8200000.00')
            ->where('trend.11.royalty', '820000.00')
            ->where('trend.11.active', 73)
            ->where('trend.11.reports', 2)
            ->where('trend.11.expected_reports', 3));
});

test('the change compares only branches that reported both months', function () {
    $sample = AnalysisSample::create();
    $sample->report('CCC', '2025-12', '0.00', '4400000.00', [25, 0, 0, 0], ['DRUM' => 25]);

    // AAA and CCC: 9,300,000 and 80 students in November, 10,400,000 and 78 in December. BBB has no November.
    $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('change', ['branches' => 2, 'revenue' => '11.8', 'active' => -2]));
});

test('there is no change without a branch that reported both months', function () {
    $sample = AnalysisSample::create();

    $this->actingAs(User::factory()->branchUser($sample->branches['BBB'])->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('trend.11.total', '2200000.00')->where('change', null));
});

test('a previous month without revenue has no percentage', function () {
    $sample = AnalysisSample::create();
    $sample->branches['AAA']->reports()->where('period', '2025-11-01')->update(['registration_revenue' => 0, 'course_revenue' => 0]);

    $this->actingAs($sample->owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('change', ['branches' => 1, 'revenue' => null, 'active' => 3]));
});

test('owners and branch users only see figures of their own branches', function (Closure $user, string $total, int $expected) {
    $sample = AnalysisSample::create();

    $this->actingAs($user($sample))->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('trend.10.total', $total)
            ->where('trend.10.expected_reports', $expected));
})->with([
    'owner' => [fn (AnalysisSample $sample) => $sample->owner, '6000000.00', 2],
    'other owner' => [fn (AnalysisSample $sample) => $sample->otherOwner, '3300000.00', 1],
    'branch user' => [fn (AnalysisSample $sample) => User::factory()->branchUser($sample->branches['CCC'])->create(), '3300000.00', 1],
]);

test('admins and approvers see what waits for approval, longest waiting first', function (string $role) {
    $sample = AnalysisSample::create();
    $sample->branches['BBB']->reports()->where('period', '2026-01-01')->update(['submitted_at' => '2026-01-10 08:00:00']);
    $oldest = MonthlyReport::factory()->for($sample->branches['CCC'])->submitted()->create(['period' => '2025-12-01', 'submitted_at' => '2026-01-03 08:00:00']);
    MonthlyReport::factory()->for($sample->branches['DDD'])->submitted()->create(['period' => '2025-12-01']);

    $this->actingAs(User::factory()->{$role}()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('toDo.awaiting_approval.total', 2)
            ->where('toDo.awaiting_approval.reports.0.id', $oldest->id)
            ->where('toDo.awaiting_approval.reports.0.branch', ['code' => 'CCC', 'name' => 'Branch CCC'])
            ->where('toDo.awaiting_approval.reports.0.period', '2025-12-01')
            ->where('toDo.awaiting_approval.reports.1.branch.code', 'BBB')
            ->where('toDo.own_reports', null));
})->with(['admin', 'approver']);

test('branches that have not submitted the month are listed', function (Closure $user, ?array $codes) {
    $sample = AnalysisSample::create();
    $sample->branches['AAA']->reports()->where('period', '2025-12-01')->update(['status' => 'draft']);

    $this->actingAs($user($sample))->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('toDo.not_submitted', fn ($list) => $codes === null
            ? $list === null
            : $list['total'] === count($codes) && array_column(collect($list['branches'])->toArray(), 'state', 'code') === $codes));
})->with([
    'admin' => [fn () => User::factory()->admin()->create(), ['AAA' => 'draft', 'CCC' => 'not_started']],
    'approver' => [fn () => User::factory()->approver()->create(), ['AAA' => 'draft', 'CCC' => 'not_started']],
    'owner' => [fn (AnalysisSample $sample) => $sample->owner, ['AAA' => 'draft']],
    'branch user' => [fn (AnalysisSample $sample) => User::factory()->branchUser($sample->branches['AAA'])->create(), null],
]);

test('long lists are shortened for admins only', function () {
    $owner = User::factory()->owner()->create();
    Branch::factory()->count(7)->for($owner, 'owner')->create();

    $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('toDo.not_submitted.total', 7)->has('toDo.not_submitted.branches', 5));
    $this->actingAs($owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('toDo.not_submitted.total', 7)
            ->has('toDo.not_submitted.branches', 7)
            ->where('toDo.awaiting_approval', null));
});

test('branch users see their report of the month and all their drafts', function () {
    $branch = Branch::factory()->create();
    $approver = User::factory()->approver()->create();
    $user = User::factory()->branchUser($branch)->create();
    $returned = MonthlyReport::factory()->for($branch)->create(['period' => '2025-08-01']);
    $returned->events()->createMany([
        ['step' => ReportStep::Submit, 'user_id' => $user->id],
        ['step' => ReportStep::Return, 'user_id' => $approver->id, 'note' => 'Please check the payments.'],
    ]);
    $takenBack = MonthlyReport::factory()->for($branch)->create(['period' => '2026-01-01']);
    $takenBack->events()->create(['step' => ReportStep::TakeBack, 'user_id' => $user->id]);
    MonthlyReport::factory()->for($branch)->approved()->create(['period' => '2025-09-01']);
    MonthlyReport::factory()->create(['period' => '2025-07-01']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('toDo.awaiting_approval', null)
            ->where('toDo.own_reports', [
                ['id' => null, 'period' => '2025-12-01', 'status' => null, 'sent_back' => null],
                ['id' => $takenBack->id, 'period' => '2026-01-01', 'status' => 'draft', 'sent_back' => null],
                ['id' => $returned->id, 'period' => '2025-08-01', 'status' => 'draft', 'sent_back' => ['step' => 'return', 'note' => 'Please check the payments.']],
            ]));
});

test('a finished report of the month is shown with its status', function () {
    $sample = AnalysisSample::create();

    $this->actingAs(User::factory()->branchUser($sample->branches['AAA'])->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('toDo.own_reports', 1)->where('toDo.own_reports.0.status', 'approved'));
});

test('the overview opens without branches or reports', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create())->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('trend', 12)->where('trend.11.total', null)->where('change', null));
})->with(['admin', 'approver', 'owner']);

test('a branch user of an inactive branch has nothing to do', function () {
    $sample = AnalysisSample::create();

    $this->actingAs(User::factory()->branchUser($sample->branches['DDD'])->create())->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('toDo.own_reports', []));
});

test('the number of queries does not grow with the number of branches', function () {
    AnalysisSample::create();
    $admin = User::factory()->admin()->create();
    $countQueries = function () use ($admin): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $countQueries();
    $before = $countQueries();

    MonthlyReport::factory()->count(3)->submitted()->create(['period' => '2025-12-01']);
    MonthlyReport::factory()->count(3)->create(['period' => '2025-12-01']);

    expect($countQueries())->toBe($before);
});

test('the full list of waiting reports matches the dashboard', function () {
    $newest = MonthlyReport::factory()->submitted()->create(['period' => '2025-12-01', 'submitted_at' => '2026-01-12 08:00:00']);
    $oldest = MonthlyReport::factory()->submitted()->create(['period' => '2025-10-01', 'submitted_at' => '2026-01-02 08:00:00']);
    $middle = MonthlyReport::factory()->submitted()->create(['period' => '2025-11-01', 'submitted_at' => '2026-01-07 08:00:00']);
    MonthlyReport::factory()->submitted()->for(Branch::factory()->create(['is_active' => false]))->create();
    MonthlyReport::factory()->approved()->create();

    $this->actingAs(User::factory()->approver()->create());

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('toDo.awaiting_approval.total', 3));
    $this->get(route('reports.index', ['filter' => ['approval' => 'waiting'], 'sort' => 'submitted_at']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reports.data', fn ($reports) => $reports->pluck('id')->all() === [$oldest->id, $middle->id, $newest->id])
            ->where('table.filter', ['approval' => 'waiting']));
});

test('the trend shows the same figures as the analysis', function () {
    $sample = AnalysisSample::create();
    $analysis = [];

    $this->actingAs($sample->owner)->get(route('analysis.index', ['unit' => 'month', 'from' => '2025-01', 'to' => '2025-12']))
        ->assertInertia(function (Assert $page) use (&$analysis): void {
            $analysis = $page->toArray()['props']['figures']['periods'];
        });

    expect($analysis)->toHaveCount(12);
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('trend', $analysis));
});

test('a reopened report shows its note', function () {
    $sample = AnalysisSample::create();
    $report = $sample->branches['AAA']->reports()->where('period', '2025-12-01')->sole();
    $report->forceFill(['status' => 'draft'])->save();
    $report->events()->create(['step' => ReportStep::Reopen, 'user_id' => User::factory()->approver()->create()->id, 'note' => 'One payment is missing.']);

    $this->actingAs(User::factory()->branchUser($sample->branches['AAA'])->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('toDo.own_reports.0.sent_back', ['step' => 'reopen', 'note' => 'One payment is missing.']));
});
