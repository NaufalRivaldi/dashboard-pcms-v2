<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\AnalysisSample;

beforeEach(function () {
    $this->travelTo('2026-01-15 12:00:00');
});

test('branches are compared in the chosen order', function () {
    $sample = AnalysisSample::create();
    [$first, $second] = [$sample->branches['CCC'], $sample->branches['AAA']];

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('compare.index', ['group' => 'branch', 'ids' => [$first->id, $second->id], 'unit' => 'month', 'from' => '2025-11', 'to' => '2026-01']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analysis/compare')
            ->where('group', 'branch')
            ->has('series', 2)
            ->where('series.0.id', $first->id)
            ->where('series.0.name', 'CCC - Branch CCC')
            ->where('series.0.figures.periods', fn ($periods) => $periods->pluck('total')->all() === ['3300000.00', null, '3500000.00'])
            ->where('series.1.name', 'AAA - Branch AAA')
            ->where('series.1.figures.periods', fn ($periods) => $periods->pluck('total')->all() === ['6000000.00', '6000000.00', '6000000.05']));
});

test('regions are compared per year', function () {
    $sample = AnalysisSample::create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('compare.index', ['group' => 'region', 'ids' => [$sample->regions['R1']->id, $sample->regions['R2']->id], 'unit' => 'year', 'from' => '2025', 'to' => '2025']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('series.0.figures.periods.0.active', 73)
            ->where('series.0.figures.periods.0.total', '14200000.00')
            ->where('series.1.figures.periods.0.active', 30)
            ->where('series.1.figures.periods.0.total', '3300000.00'));
});

test('without a choice there is nothing to compare', function (Closure $user) {
    $this->actingAs($user())->get(route('compare.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('group', 'branch')
            ->where('series', [])
            ->where('filterErrors', []));
})->with([
    'admin of an empty system' => [fn () => User::factory()->admin()->create()],
    'owner without branches' => [fn () => User::factory()->owner()->create()],
]);

test('two to four different choices are needed', function (Closure $ids, string $message) {
    $sample = AnalysisSample::create();

    $this->actingAs(User::factory()->admin()->create())->get(route('compare.index', ['group' => 'branch', 'ids' => $ids($sample)]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('series', [])
            ->where('filterErrors.ids', $message));
})->with([
    'one' => [fn (AnalysisSample $sample) => [$sample->branches['AAA']->id], 'Pilih dua sampai empat untuk dibandingkan.'],
    'one and an empty field' => [fn (AnalysisSample $sample) => [$sample->branches['AAA']->id, ''], 'Pilih dua sampai empat untuk dibandingkan.'],
    'five' => [fn () => [1, 2, 3, 4, 5], 'Pilih dua sampai empat untuk dibandingkan.'],
    'the same twice' => [fn (AnalysisSample $sample) => [$sample->branches['AAA']->id, $sample->branches['AAA']->id], 'Pilih setiap cabang atau wilayah hanya satu kali.'],
    'an inactive branch' => [fn (AnalysisSample $sample) => [$sample->branches['AAA']->id, $sample->branches['DDD']->id], 'Pilihan ini tidak tersedia.'],
    'no numbers' => [fn (AnalysisSample $sample) => [$sample->branches['AAA']->id, ['x']], 'Pilihan ini tidak tersedia.'],
    'no list' => [fn () => 'x', 'Pilih dua sampai empat untuk dibandingkan.'],
]);

test('owners cannot compare with a branch of someone else', function () {
    $sample = AnalysisSample::create();

    $this->actingAs($sample->owner)
        ->get(route('compare.index', ['group' => 'branch', 'ids' => [$sample->branches['AAA']->id, $sample->branches['CCC']->id]]))
        ->assertOk()
        ->assertDontSee('Branch CCC')
        ->assertInertia(fn (Assert $page) => $page
            ->where('series', [])
            ->where('filterErrors.ids', 'Pilihan ini tidak tersedia.'));
});

test('approvers and branch users cannot compare', function (Closure $user) {
    $this->actingAs($user())->get(route('compare.index'))->assertForbidden();
})->with([
    'approver' => [fn () => User::factory()->approver()->create()],
    'branch user' => [fn () => User::factory()->branchUser()->create()],
]);
