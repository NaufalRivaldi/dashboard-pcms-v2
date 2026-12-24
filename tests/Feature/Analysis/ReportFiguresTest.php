<?php

use App\Enums\BranchGroup;
use App\Enums\PeriodUnit;
use App\Enums\ReportStatus;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\Analysis\AnalysisRange;
use App\Support\Analysis\ReportFigures;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\AnalysisSample;

beforeEach(function () {
    $this->travelTo('2026-01-15 12:00:00');
});

function rangeOf(PeriodUnit $unit, string $from, string $to): AnalysisRange
{
    return new AnalysisRange($unit, CarbonImmutable::parse($from), CarbonImmutable::parse($to));
}

/**
 * @return array<string, int|string|null>
 */
function figuresRow(string $period, int $branches, ?string $registration, ?string $course, ?string $total, ?string $royalty, ?int $active, ?int $new, ?int $leaving, ?int $onLeave, int $reports, int $expectedReports): array
{
    return [
        'period' => $period, 'branches' => $branches, 'reports' => $reports, 'expected_reports' => $expectedReports, 'registration' => $registration, 'course' => $course, 'total' => $total,
        'royalty' => $royalty, 'active' => $active, 'new' => $new, 'leaving' => $leaving, 'on_leave' => $onLeave,
    ];
}

test('monthly figures add up all branches', function () {
    $sample = AnalysisSample::create();

    $figures = ReportFigures::for(User::factory()->admin()->create(), rangeOf(PeriodUnit::Month, '2025-11-01', '2026-01-01'));

    expect($figures['branches'])->toBe(3)
        ->and($figures['periods'])->toBe([
            figuresRow('2025-11', 2, '1300000.00', '8000000.00', '9300000.00', '930000.00', 80, 6, 5, 1, 2, 3),
            figuresRow('2025-12', 2, '700000.00', '7500000.00', '8200000.00', '820000.00', 73, 6, 1, 3, 2, 3),
            figuresRow('2026-01', 2, '750000.55', '8749999.50', '9500000.05', '950000.01', 83, 3, 3, 1, 2, 3),
        ])
        ->and($figures['totals'])->toBe([
            'registration' => '2750000.55', 'course' => '24249999.50', 'total' => '27000000.05', 'royalty' => '2700000.01',
            'new' => 15, 'leaving' => 9,
        ])
        ->and($figures['subjects'])->toBe([
            ['id' => $sample->subjects['DRUM']->id, 'name' => 'DRUM', 'counts' => ['2025-11' => 60, '2025-12' => 31, '2026-01' => 61]],
            ['id' => $sample->subjects['PIANO']->id, 'name' => 'PIANO', 'counts' => ['2025-11' => 20, '2025-12' => 42, '2026-01' => 22]],
        ])
        ->and($figures['education_levels'])->toBe([
            ['id' => $sample->educationLevel->id, 'name' => 'SD', 'counts' => ['2025-11' => 80, '2025-12' => 73, '2026-01' => 83]],
        ]);
});

test('yearly figures count every branch with its latest month', function () {
    AnalysisSample::create();

    $figures = ReportFigures::for(User::factory()->admin()->create(), rangeOf(PeriodUnit::Year, '2025-01-01', '2026-01-01'));

    expect($figures['periods'])->toBe([
        figuresRow('2025', 3, '2000000.00', '15500000.00', '17500000.00', '1750000.00', 103, 12, 6, 3, 4, 36),
        figuresRow('2026', 2, '750000.55', '8749999.50', '9500000.05', '950000.01', 83, 3, 3, 1, 2, 3),
    ])
        ->and(array_column($figures['subjects'], 'counts', 'name'))->toBe([
            'DRUM' => ['2025' => 61, '2026' => 61],
            'PIANO' => ['2025' => 42, '2026' => 22],
        ])
        ->and($figures['education_levels'][0]['counts'])->toBe(['2025' => 103, '2026' => 83]);
});

test('subjects are sorted by their students in the last period with data', function () {
    AnalysisSample::create();

    $figures = ReportFigures::for(User::factory()->admin()->create(), rangeOf(PeriodUnit::Month, '2025-11-01', '2025-12-01'));

    expect(array_column($figures['subjects'], 'name'))->toBe(['PIANO', 'DRUM']);
});

test('a reopened report no longer counts', function () {
    $sample = AnalysisSample::create();
    $sample->branches['AAA']->reports()->where('period', '2026-01-01')->update(['status' => ReportStatus::Draft]);

    $figures = ReportFigures::for(User::factory()->admin()->create(), rangeOf(PeriodUnit::Month, '2026-01-01', '2026-01-01'));

    expect($figures['periods'])->toBe([figuresRow('2026-01', 1, '0.00', '3500000.00', '3500000.00', '350000.00', 28, 0, 2, 1, 1, 3)]);
});

test('a group only contains its own branches', function (BranchGroup $group, string $name, array $expected) {
    $sample = AnalysisSample::create();
    $id = ($sample->branches + $sample->regions + $sample->subRegions)[$name]->id;

    $figures = ReportFigures::for(User::factory()->admin()->create(), rangeOf(PeriodUnit::Month, '2025-11-01', '2025-12-01'), $group, $id);

    expect($figures['branches'])->toBe($expected['branches'])
        ->and(array_column($figures['periods'], 'branches'))->toBe($expected['reported'])
        ->and(array_column($figures['periods'], 'total'))->toBe($expected['total'])
        ->and(array_column($figures['periods'], 'active'))->toBe($expected['active']);
})->with([
    'region' => [BranchGroup::Region, 'R1', ['branches' => 2, 'reported' => [1, 2], 'total' => ['6000000.00', '8200000.00'], 'active' => [50, 73]]],
    'sub-region' => [BranchGroup::SubRegion, 'S1', ['branches' => 2, 'reported' => [2, 1], 'total' => ['9300000.00', '6000000.00'], 'active' => [80, 53]]],
    'branch' => [BranchGroup::Branch, 'BBB', ['branches' => 1, 'reported' => [0, 1], 'total' => [null, '2200000.00'], 'active' => [null, 20]]],
]);

test('owners only see the sum of their own branches in a shared region', function () {
    $sample = AnalysisSample::create();
    $sample->branches['BBB']->update(['owner_id' => $sample->otherOwner->id]);

    $figures = ReportFigures::for($sample->owner, rangeOf(PeriodUnit::Month, '2025-12-01', '2025-12-01'), BranchGroup::Region, $sample->regions['R1']->id);

    expect($figures['branches'])->toBe(1)
        ->and($figures['periods'])->toBe([figuresRow('2025-12', 1, '500000.00', '5500000.00', '6000000.00', '600000.00', 53, 4, 1, 2, 1, 1)]);
});

test('a branch that stopped reporting counts with its last month', function () {
    $sample = AnalysisSample::create();

    foreach (range(1, 6) as $month) {
        $sample->report('AAA', sprintf('2024-%02d', $month), '100.00', '900.00', [40 + $month, 1, 0, $month], ['DRUM' => 40 + $month]);
    }

    $figures = ReportFigures::for(User::factory()->admin()->create(), rangeOf(PeriodUnit::Year, '2024-01-01', '2024-12-01'));

    expect($figures['periods'])->toBe([figuresRow('2024', 1, '600.00', '5400.00', '6000.00', '600.00', 46, 6, 0, 6, 6, 36)])
        ->and($figures['subjects'][0]['counts'])->toBe(['2024' => 46]);
});

test('every month of a long range is listed and months without reports are empty', function () {
    AnalysisSample::create();

    $figures = ReportFigures::for(User::factory()->admin()->create(), rangeOf(PeriodUnit::Month, '2023-10-01', '2026-01-01'));

    expect($figures['periods'])->toHaveCount(28)
        ->and(array_column($figures['periods'], 'period'))->toContain('2023-10', '2024-06', '2025-01', '2026-01')
        ->and($figures['periods'][14])->toBe(figuresRow('2024-12', 0, null, null, null, null, null, null, null, null, 0, 3))
        ->and($figures['subjects'][0]['counts'])->toHaveCount(28)
        ->and($figures['subjects'][0]['counts']['2024-12'])->toBeNull();
});

test('there are no figures without reports', function () {
    $owner = User::factory()->owner()->create();

    $figures = ReportFigures::for($owner, rangeOf(PeriodUnit::Year, '2026-01-01', '2026-12-01'));

    expect($figures)->toBe([
        'branches' => 0,
        'periods' => [figuresRow('2026', 0, null, null, null, null, null, null, null, null, 0, 0)],
        'totals' => ['registration' => null, 'course' => null, 'total' => null, 'royalty' => null, 'new' => null, 'leaving' => null],
        'subjects' => [],
        'education_levels' => [],
    ]);
});

test('the number of queries does not grow with the number of branches', function (PeriodUnit $unit) {
    AnalysisSample::create();
    $admin = User::factory()->admin()->create();
    $countQueries = function () use ($admin, $unit): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ReportFigures::for($admin, rangeOf($unit, '2025-01-01', '2026-12-01'));
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $before = $countQueries();

    MonthlyReport::factory()->count(9)->approved()->recycle(User::factory()->create())
        ->sequence(fn (): array => ['branch_id' => Branch::factory()])
        ->create(['period' => '2025-10-01']);

    expect($countQueries())->toBe($before);
})->with(PeriodUnit::cases());
