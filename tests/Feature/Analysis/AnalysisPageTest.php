<?php

use App\Models\Branch;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\AnalysisSample;

beforeEach(function () {
    $this->travelTo('2026-01-15 12:00:00');
});

test('only branch users have no analysis screens', function (User $user, array $abilities) {
    expect([
        'viewAnalysis' => $user->can('view-analysis'),
        'compareBranches' => $user->can('compare-branches'),
        'viewMissingReports' => $user->can('view-missing-reports'),
    ])->toBe($abilities);
    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can', fn ($can) => $can->only(array_keys($abilities))->all() === $abilities));
})->with([
    'admin' => [fn () => User::factory()->admin()->create(), ['viewAnalysis' => true, 'compareBranches' => true, 'viewMissingReports' => true]],
    'owner' => [fn () => User::factory()->owner()->create(), ['viewAnalysis' => true, 'compareBranches' => true, 'viewMissingReports' => false]],
    'approver' => [fn () => User::factory()->approver()->create(), ['viewAnalysis' => true, 'compareBranches' => false, 'viewMissingReports' => true]],
    'branch user' => [fn () => User::factory()->branchUser()->create(), ['viewAnalysis' => false, 'compareBranches' => false, 'viewMissingReports' => false]],
]);

test('the analysis page is closed to guests and branch users', function () {
    $this->get(route('analysis.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->branchUser()->create())->get(route('analysis.index'))->assertForbidden();
});

test('the analysis starts with the last twelve months of all branches', function () {
    AnalysisSample::create();

    $this->actingAs(User::factory()->approver()->create())->get(route('analysis.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analysis/index')
            ->where('range', ['unit' => 'month', 'from' => '2025-02', 'to' => '2026-01'])
            ->where('selection', null)
            ->where('filterErrors', [])
            ->where('limits', ['first' => '2020-01', 'latest' => '2026-01'])
            ->where('figures.branches', 3)
            ->where('figures.periods.11.total', '9500000.05')
            ->has('options.branch', 3)
            ->has('options.region', 2)
            ->has('options.sub_region', 2));
});

test('the address decides what is analysed', function () {
    $sample = AnalysisSample::create();
    $region = $sample->regions['R1'];

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('analysis.index', ['unit' => 'month', 'from' => '2025-11', 'to' => '2025-12', 'group' => 'region', 'id' => $region->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('range', ['unit' => 'month', 'from' => '2025-11', 'to' => '2025-12'])
            ->where('selection', ['group' => 'region', 'id' => $region->id, 'name' => 'Region R1'])
            ->where('figures.branches', 2)
            ->where('figures.periods', fn ($periods) => $periods->pluck('total')->all() === ['6000000.00', '8200000.00']));

    $this->get(route('analysis.index', ['unit' => 'year', 'from' => '2025', 'to' => '2026']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('range', ['unit' => 'year', 'from' => '2025', 'to' => '2026'])
            ->where('figures.periods', fn ($periods) => $periods->pluck('active', 'period')->all() === [2025 => 103, 2026 => 83]));
});

test('owners choose from their own active branches only', function () {
    $sample = AnalysisSample::create();

    $this->actingAs($sample->owner)->get(route('analysis.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('options', fn ($options) => $options->map(fn ($records) => array_column($records, 'name'))->all() === [
                'branch' => ['AAA - Branch AAA', 'BBB - Branch BBB'],
                'region' => ['Region R1'],
                'sub_region' => ['Sub-region S1', 'Sub-region S2'],
            ])
            ->where('figures.branches', 2));
});

test('owners cannot choose something that is not theirs', function (string $group, Closure $record) {
    $sample = AnalysisSample::create();
    $record = $record($sample);

    $this->actingAs($sample->owner)->get(route('analysis.index', ['group' => $group, 'id' => $record->id]))
        ->assertOk()
        ->assertDontSee($record->name)
        ->assertInertia(fn (Assert $page) => $page
            ->where('selection', null)
            ->where('filterErrors.id', 'Pilihan ini tidak tersedia.')
            ->where('figures', null));
})->with([
    'branch of someone else' => ['branch', fn (AnalysisSample $sample) => $sample->branches['CCC']],
    'region without own branches' => ['region', fn (AnalysisSample $sample) => $sample->regions['R2']],
    'inactive branch' => ['branch', fn (AnalysisSample $sample) => $sample->branches['DDD']],
]);

test('a wrong address is explained instead of failing', function (array $query, string $field) {
    AnalysisSample::create();

    $this->actingAs(User::factory()->admin()->create())->get(route('analysis.index', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('range', ['unit' => 'month', 'from' => '2025-02', 'to' => '2026-01'])
            ->where('figures', null)
            ->has("filterErrors.{$field}"));
})->with([
    'month that does not exist' => [['unit' => 'month', 'from' => '2025-13', 'to' => '2025-12'], 'from'],
    'list instead of a month' => [['unit' => 'month', 'from' => ['x'], 'to' => '2025-12'], 'from'],
    'year for a month' => [['unit' => 'month', 'from' => '2025', 'to' => '2025'], 'from'],
    'before the first month' => [['unit' => 'year', 'from' => '2019', 'to' => '2025'], 'from'],
    'after the latest month' => [['unit' => 'month', 'from' => '2025-12', 'to' => '2026-02'], 'to'],
    'missing end' => [['unit' => 'month', 'from' => '2025-12'], 'to'],
    'unknown unit' => [['unit' => ['x'], 'from' => '2025-11', 'to' => '2025-12'], 'unit'],
    'id without a group' => [['id' => '1'], 'group'],
    'group without an id' => [['group' => 'region'], 'id'],
    'id that is not a number' => [['group' => 'region', 'id' => ['x']], 'id'],
    'id that is too large' => [['group' => 'region', 'id' => '99999999999999999999'], 'id'],
]);

test('thirty six months are allowed', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('analysis.index', ['unit' => 'month', 'from' => '2023-01', 'to' => '2025-12']))
        ->assertInertia(fn (Assert $page) => $page->where('filterErrors', [])->has('figures.periods', 36));
});

test('the page opens without any branch or report', function () {
    Branch::query()->delete();

    $this->actingAs(User::factory()->owner()->create())->get(route('analysis.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('figures.branches', 0)->where('options.branch', []));
});

test('a refused choice keeps the chosen dates', function (string $from, string $to, array $choice, string $field) {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('analysis.index', ['unit' => 'month', 'from' => $from, 'to' => $to, ...$choice]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('range', ['unit' => 'month', 'from' => $from, 'to' => $to])
            ->where('figures', null)
            ->has("filterErrors.{$field}"));
})->with([
    'end before start' => ['2025-12', '2025-11', [], 'to'],
    'too many months' => ['2022-12', '2025-12', [], 'to'],
    'unknown branch' => ['2025-06', '2025-08', ['group' => 'branch', 'id' => 999], 'id'],
]);

test('a refused choice still tells what was asked for', function (array $query) {
    $this->actingAs(User::factory()->admin()->create())->get(route('analysis.index', $query))
        ->assertInertia(fn (Assert $page) => $page
            ->where('group', 'region')
            ->where('selection', null)
            ->has('filterErrors.id'));
})->with([
    'unknown region' => [['group' => 'region', 'id' => 999]],
    'no region chosen' => [['group' => 'region']],
]);
