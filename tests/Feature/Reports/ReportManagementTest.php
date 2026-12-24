<?php

use App\Enums\ReportPartType;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->travelTo('2026-12-23 10:00:00'));

test('guests are sent to the login page', function () {
    $this->get(route('reports.index'))->assertRedirect(route('login'));
});

test('a branch user starts a report for their own branch only', function () {
    $user = User::factory()->branchUser()->create();
    $other = Branch::factory()->create();

    $response = $this->actingAs($user)->post(route('reports.store'), ['period' => '2026-11', 'branch_id' => $other->id]);

    $report = MonthlyReport::query()->sole();
    $response->assertRedirect(route('reports.show', $report));
    expect($report->branch_id)->toBe($user->branch_id)
        ->and($report->period->toDateString())->toBe('2026-11-01')
        ->and($report->isDraft())->toBeTrue();
});

test('an admin chooses an active branch', function () {
    $this->actingAs(User::factory()->admin()->create());
    $branch = Branch::factory()->create();

    $this->post(route('reports.store'), ['period' => '2026-11'])->assertSessionHasErrors('branch_id');
    $this->post(route('reports.store'), ['period' => '2026-11', 'branch_id' => Branch::factory()->inactive()->create()->id])
        ->assertSessionHasErrors('branch_id');
    $this->post(route('reports.store'), ['period' => '2026-11', 'branch_id' => $branch->id])->assertSessionHasNoErrors();

    expect(MonthlyReport::query()->sole()->branch_id)->toBe($branch->id);
});

test('starting an existing report opens it', function () {
    $report = MonthlyReport::factory()->approved()->create(['period' => '2026-11-01']);

    $this->actingAs(User::factory()->branchUser($report->branch)->create())
        ->post(route('reports.store'), ['period' => '2026-11'])
        ->assertRedirect(route('reports.show', $report));

    expect(MonthlyReport::query()->count())->toBe(1);
});

test('only months from 2020 until now can be started', function (string $period, bool $allowed) {
    $response = $this->actingAs(User::factory()->branchUser()->create())->post(route('reports.store'), ['period' => $period]);

    $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('period');
})->with([['2020-01', true], ['2026-12', true], ['2019-12', false], ['2027-01', false], ['2026-13', false], ['x', false], ['', false]]);

test('a new month starts at midnight in jakarta', function () {
    $this->travelTo('2026-12-31 17:00:00');

    $this->actingAs(User::factory()->branchUser()->create())
        ->post(route('reports.store'), ['period' => '2027-01'])
        ->assertSessionHasNoErrors();
});

test('owners and approvers cannot start a report', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())
        ->post(route('reports.store'), ['period' => '2026-11', 'branch_id' => Branch::factory()->create()->id])
        ->assertForbidden();
})->with(['owner', 'approver']);

describe('the list', function () {
    test('shows the reports of visible branches, newest first', function () {
        $branch = Branch::factory()->create();
        MonthlyReport::factory()->create();
        $old = MonthlyReport::factory()->for($branch)->create(['period' => '2026-09-01']);
        $new = MonthlyReport::factory()->for($branch)->withPart(ReportPartType::Payments)->withPart(ReportPartType::Subjects)
            ->create(['period' => '2026-10-01', 'registration_revenue' => '100.50', 'course_revenue' => '200', 'active_students_count' => 7]);

        $this->actingAs(User::factory()->branchUser($branch)->create())->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/index')
                ->has('reports.data', 2)
                ->where('reports.data.0', [
                    'id' => $new->id,
                    'period' => '2026-10-01',
                    'branch' => ['code' => $branch->code, 'name' => $branch->name],
                    'status' => 'draft',
                    'parts_count' => 2,
                    'revenue' => '300.50',
                    'active_students_count' => 7,
                ])
                ->where('reports.data.1.id', $old->id)
                ->where('reports.data.1.revenue', null)
                ->where('options.periods', ['2026-10-01', '2026-09-01'])
                ->where('options.branches', [])
                ->where('can.create', true));
    });

    test('filters by month and status', function () {
        $this->actingAs(User::factory()->approver()->create());
        $draft = MonthlyReport::factory()->create(['period' => '2026-10-01']);
        $approved = MonthlyReport::factory()->approved()->create(['period' => '2026-11-01']);

        $this->get(route('reports.index', ['filter' => ['period' => '2026-10-01']]))
            ->assertInertia(fn (Assert $page) => $page->has('reports.data', 1)->where('reports.data.0.id', $draft->id));
        $this->get(route('reports.index', ['filter' => ['status' => 'approved']]))
            ->assertInertia(fn (Assert $page) => $page->has('reports.data', 1)->where('reports.data.0.id', $approved->id)
                ->where('can.create', false));
    });

    test('lists reports without a number last in both directions', function (string $sort, array $students) {
        foreach ([null, 50, 70] as $count) {
            MonthlyReport::factory()->create(['active_students_count' => $count]);
        }

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('reports.index', ['sort' => $sort]));

        expect(array_column($response->inertiaProps('reports.data'), 'active_students_count'))->toBe($students);
    })->with([['active_students_count', [50, 70, null]], ['-active_students_count', [70, 50, null]]]);

    test('searches branch code and name', function (string $search) {
        $this->actingAs(User::factory()->admin()->create());
        $kemang = MonthlyReport::factory()->for(Branch::factory()->state(['code' => 'KMG', 'name' => 'Selatan']))->create();
        MonthlyReport::factory()->for(Branch::factory()->state(['code' => 'TBT', 'name' => 'Tebet']))->create();

        $this->get(route('reports.index', ['search' => $search]))
            ->assertInertia(fn (Assert $page) => $page->has('reports.data', 1)->where('reports.data.0.id', $kemang->id));
    })->with(['kmg', 'selat']);

    test('needs a fixed number of queries', function () {
        $this->actingAs(User::factory()->admin()->create());
        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('reports.index'))->assertOk();

            return count(DB::getQueryLog());
        };

        MonthlyReport::factory()->count(2)->create();
        $withTwo = $countQueries();
        MonthlyReport::factory()->count(7)->create();

        expect($countQueries())->toBe($withTwo);
    });

    test('offers active branches to admins', function () {
        $branch = Branch::factory()->create(['code' => 'KMG', 'name' => 'Kemang']);
        Branch::factory()->inactive()->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page->where('options.branches', [
                ['id' => $branch->id, 'code' => 'KMG', 'name' => 'Kemang', 'is_active' => true],
            ]));
    });
});

test('the report shows all six parts', function () {
    $report = MonthlyReport::factory()->for(Branch::factory()->state(['code' => 'KMG']))->withPart(ReportPartType::Payments)
        ->create(['registration_revenue' => '100', 'course_revenue' => '200']);
    $part = $report->parts()->sole();

    $this->actingAs(User::factory()->branchUser($report->branch)->create())->get(route('reports.show', $report))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/show')
            ->where('report.period', '2026-11-01')
            ->where('report.registration_revenue', '100.00')
            ->has('report.parts', 6)
            ->where('report.parts.0.type', 'payments')
            ->where('report.parts.0.source', 'uploaded')
            ->where('report.parts.0.expected_filename', 'KMG-LA03-202611.CSV')
            ->where('report.parts.0.provided_by', $part->user->name)
            ->where('report.parts.0.edited_by', null)
            ->where('report.parts.5.type', 'on_leave_students')
            ->where('report.parts.5.source', null)
            ->where('can', ['update' => true, 'delete' => true, 'export' => false, 'steps' => ['submit']]));
});

test('reports of other branches are not shown', function () {
    $this->actingAs(User::factory()->branchUser()->create())
        ->get(route('reports.show', MonthlyReport::factory()->create()))
        ->assertForbidden();
});

test('a branch user deletes a draft of the own branch', function () {
    $report = MonthlyReport::factory()->withPart(ReportPartType::Payments)->create();

    $this->actingAs(User::factory()->branchUser($report->branch)->create())
        ->delete(route('reports.destroy', $report))
        ->assertRedirect(route('reports.index'));

    expect($report->fresh())->toBeNull();
});

test('submitted reports and reports of other branches are not deleted', function () {
    $submitted = MonthlyReport::factory()->submitted()->create();
    $this->actingAs(User::factory()->branchUser($submitted->branch)->create());

    $this->delete(route('reports.destroy', $submitted))->assertForbidden();
    $this->delete(route('reports.destroy', MonthlyReport::factory()->create()))->assertForbidden();

    expect(MonthlyReport::query()->count())->toBe(2);
});
