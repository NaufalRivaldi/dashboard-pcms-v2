<?php

use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\AnalysisSample;

beforeEach(function () {
    $this->travelTo('2026-01-15 12:00:00');
});

/**
 * @return Closure(Collection<int, array<string, mixed>>): bool
 */
function rankedAs(string $figure, array $expected): Closure
{
    return fn ($entries): bool => $entries->mapWithKeys(fn (array $entry): array => [$entry['code'] => $entry[$figure]])->all() === $expected;
}

test('the top of a year uses all months for revenue and the latest month for students', function () {
    AnalysisSample::create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('rankings.index', ['order' => 'top', 'unit' => 'year', 'period' => '2025']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analysis/rankings')
            ->where('order', 'top')
            ->where('period', ['unit' => 'year', 'value' => '2025'])
            ->where('ranking.participants', 3)
            ->where('ranking.revenue.0', [
                'code' => 'AAA', 'name' => 'Branch AAA', 'months' => 2,
                'registration' => '1500000.00', 'course' => '10500000.00', 'total' => '12000000.00', 'royalty' => '1200000.00',
            ])
            ->where('ranking.revenue', rankedAs('total', ['AAA' => '12000000.00', 'CCC' => '3300000.00', 'BBB' => '2200000.00']))
            ->where('ranking.students.0', [
                'code' => 'AAA', 'name' => 'Branch AAA', 'months' => 2, 'active' => 53, 'new' => 9, 'leaving' => 3, 'on_leave' => 2,
            ])
            ->where('ranking.students', rankedAs('active', ['AAA' => 53, 'CCC' => 30, 'BBB' => 20]))
            ->where('ranking.subjects', fn ($subjects) => $subjects->pluck('counts', 'name')->all() === [
                'DRUM' => ['AAA' => 31, 'CCC' => 30, 'BBB' => 0],
                'PIANO' => ['AAA' => 22, 'CCC' => 0, 'BBB' => 20],
            ])
            ->where('ranking.education_levels.0.counts', ['AAA' => 53, 'CCC' => 30, 'BBB' => 20]));
});

test('the bottom starts with the lowest branch', function () {
    AnalysisSample::create();

    $this->actingAs(User::factory()->approver()->create())
        ->get(route('rankings.index', ['order' => 'bottom', 'unit' => 'year', 'period' => '2025']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('ranking.revenue', rankedAs('total', ['BBB' => '2200000.00', 'CCC' => '3300000.00', 'AAA' => '12000000.00']))
            ->where('ranking.students', rankedAs('active', ['BBB' => 20, 'CCC' => 30, 'AAA' => 53])));
});

test('it opens with the newest month that has approved reports of active branches', function () {
    AnalysisSample::create();

    $this->actingAs(User::factory()->admin()->create())->get(route('rankings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('order', 'top')
            ->where('period', ['unit' => 'month', 'value' => '2026-01'])
            ->where('ranking.participants', 2)
            ->where('ranking.revenue', rankedAs('total', ['AAA' => '6000000.05', 'CCC' => '3500000.00']))
            ->where('ranking.students', rankedAs('active', ['AAA' => 55, 'CCC' => 28])));
});

test('leaving students do not lift a branch', function () {
    $sample = AnalysisSample::create();
    $sample->report('AAA', '2024-05', '0.00', '0.00', [40, 0, 60, 0], ['DRUM' => 40]);
    $sample->report('BBB', '2024-05', '0.00', '0.00', [50, 0, 0, 0], ['DRUM' => 50]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('rankings.index', ['unit' => 'month', 'period' => '2024-05']))
        ->assertInertia(fn (Assert $page) => $page->where('ranking.students', rankedAs('active', ['BBB' => 50, 'AAA' => 40])));
});

test('at most five branches are shown and equal branches follow their code', function (string $order, array $revenue) {
    foreach (['E5', 'E1', 'E7', 'E3', 'E2', 'E6', 'E4'] as $code) {
        MonthlyReport::factory()->for(Branch::factory()->create(['code' => $code]))->approved()->create([
            'period' => '2024-05-01',
            'registration_revenue' => $code === 'E7' ? '200.00' : '100.00',
            'course_revenue' => '0.00',
        ]);
    }

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('rankings.index', ['order' => $order, 'unit' => 'month', 'period' => '2024-05']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('ranking.participants', 7)
            ->where('ranking.revenue', fn ($entries) => $entries->pluck('code')->all() === $revenue));
})->with([
    'top' => ['top', ['E7', 'E1', 'E2', 'E3', 'E4']],
    'bottom' => ['bottom', ['E1', 'E2', 'E3', 'E4', 'E5']],
]);

test('owners only see their own branches', function () {
    $sample = AnalysisSample::create();

    $this->actingAs($sample->owner)
        ->get(route('rankings.index', ['unit' => 'year', 'period' => '2025']))
        ->assertDontSee('Branch CCC')
        ->assertInertia(fn (Assert $page) => $page
            ->where('ranking.participants', 2)
            ->where('ranking.students', rankedAs('active', ['AAA' => 53, 'BBB' => 20])));
});

test('branch users cannot open the rankings', function () {
    $this->actingAs(User::factory()->branchUser()->create())->get(route('rankings.index'))->assertForbidden();
});

test('the rankings open without any report', function () {
    $this->actingAs(User::factory()->owner()->create())->get(route('rankings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('period', ['unit' => 'month', 'value' => '2026-01'])
            ->where('ranking', ['participants' => 0, 'revenue' => [], 'students' => [], 'subjects' => [], 'education_levels' => []]));
});

test('a wrong address is explained', function (array $query, string $field) {
    $this->actingAs(User::factory()->admin()->create())->get(route('rankings.index', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('ranking', null)->has("filterErrors.{$field}"));
})->with([
    'unknown order' => [['order' => 'middle'], 'order'],
    'month that does not exist' => [['unit' => 'month', 'period' => '2025-13'], 'period'],
    'list instead of a month' => [['unit' => 'month', 'period' => ['x']], 'period'],
    'future year' => [['unit' => 'year', 'period' => '2027'], 'period'],
    'missing period' => [['unit' => 'year'], 'period'],
]);
