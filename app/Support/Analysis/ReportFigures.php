<?php

namespace App\Support\Analysis;

use App\Enums\BranchGroup;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\Reports\Royalty;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use stdClass;

/**
 * The figures of all approved reports a user may see, per month or year.
 *
 * @phpstan-import-type BreakdownRow from StudentBreakdown
 *
 * @phpstan-type PeriodFigures array{
 *     period: string, branches: int, reports: int, expected_reports: int,
 *     registration: string|null, course: string|null, total: string|null, royalty: string|null,
 *     active: int|null, new: int|null, leaving: int|null, on_leave: int|null,
 * }
 * @phpstan-type Figures array{
 *     branches: int,
 *     periods: list<PeriodFigures>,
 *     totals: array{registration: string|null, course: string|null, total: string|null, royalty: string|null, new: int|null, leaving: int|null},
 *     subjects: list<BreakdownRow>,
 *     education_levels: list<BreakdownRow>,
 * }
 */
final class ReportFigures
{
    /**
     * @return Figures
     */
    public static function for(User $user, AnalysisRange $range, ?BranchGroup $group = null, ?int $id = null): array
    {
        $branches = self::branches($user, $group, $id);
        $reports = self::reports($user, $range, $branches);
        $latestReports = LatestReports::of($reports, $range);
        $branchCount = $branches->count();
        $periods = self::periods($range, $reports, $latestReports, $branchCount);

        $breakdown = new StudentBreakdown(
            $latestReports,
            'period',
            fn (string $month): string => $range->periodOf(CarbonImmutable::parse($month)),
            array_map(fn (?int $active): ?int => $active === null ? null : 0, array_column($periods, 'active', 'period')),
        );
        $lastPeriod = array_find(array_reverse($periods), fn (array $period): bool => $period['branches'] > 0)['period'] ?? '';

        return [
            'branches' => $branchCount,
            'periods' => $periods,
            'totals' => self::totals($periods),
            'subjects' => array_values($breakdown->subjects()->sortByDesc(fn (array $subject): int => $subject['counts'][$lastPeriod] ?? 0)->all()),
            'education_levels' => array_values($breakdown->educationLevels()->all()),
        ];
    }

    /**
     * The same figures of all branches, without the subjects and education levels.
     *
     * @return list<PeriodFigures>
     */
    public static function trend(User $user, AnalysisRange $range): array
    {
        $branches = self::branches($user);
        $reports = self::reports($user, $range, $branches);

        return self::periods($range, $reports, LatestReports::of($reports, $range), $branches->count());
    }

    /**
     * @return Builder<Branch>
     */
    private static function branches(User $user, ?BranchGroup $group = null, ?int $id = null): Builder
    {
        $branches = Branch::query()->where('is_active', true)->visibleTo($user);

        return $group === null ? $branches : $branches->where($group->column(), $id);
    }

    /**
     * @param  Builder<Branch>  $branches
     * @return Builder<MonthlyReport>
     */
    private static function reports(User $user, AnalysisRange $range, Builder $branches): Builder
    {
        return MonthlyReport::query()
            ->countedFor($user)
            ->whereIn('branch_id', $branches->clone()->select('id'))
            ->whereBetween('period', $range->bounds());
    }

    /**
     * @param  Builder<MonthlyReport>  $reports
     * @param  Builder<MonthlyReport>  $latestReports
     * @return list<PeriodFigures>
     */
    private static function periods(AnalysisRange $range, Builder $reports, Builder $latestReports, int $branchCount): array
    {
        $sums = $reports->clone()->toBase()
            ->groupBy('period')
            ->selectRaw('period, count(*) as reports, sum(registration_revenue) as registration, sum(course_revenue) as course')
            ->selectRaw('sum(new_students_count) as new, sum(leaving_students_count) as leaving')
            ->get()
            ->groupBy(fn (stdClass $month): string => self::periodOf($range, $month));

        $moments = $latestReports->clone()->toBase()
            ->groupBy('period')
            ->selectRaw('period, count(*) as branches, sum(active_students_count) as active, sum(on_leave_students_count) as on_leave')
            ->get()
            ->groupBy(fn (stdClass $month): string => self::periodOf($range, $month));

        return array_map(
            fn (string $period): array => self::period($period, $branchCount * $range->monthsIn($period), $sums->get($period), $moments->get($period)),
            $range->periods(),
        );
    }

    private static function periodOf(AnalysisRange $range, stdClass $month): string
    {
        return $range->periodOf(CarbonImmutable::parse($month->period));
    }

    /**
     * @param  Collection<int, stdClass>|null  $sums
     * @param  Collection<int, stdClass>|null  $moments
     * @return PeriodFigures
     */
    private static function period(string $period, int $expectedReports, ?Collection $sums, ?Collection $moments): array
    {
        if ($sums === null || $moments === null) {
            return [
                'period' => $period, 'branches' => 0, 'reports' => 0, 'expected_reports' => $expectedReports,
                'registration' => null, 'course' => null, 'total' => null, 'royalty' => null,
                'active' => null, 'new' => null, 'leaving' => null, 'on_leave' => null,
            ];
        }

        return [
            'period' => $period,
            'branches' => (int) $moments->sum('branches'),
            'reports' => (int) $sums->sum('reports'),
            'expected_reports' => $expectedReports,
            ...self::revenue(
                $sums->map(fn (stdClass $month): BigDecimal => Money::fromSum($month->registration)),
                $sums->map(fn (stdClass $month): BigDecimal => Money::fromSum($month->course)),
            ),
            'active' => (int) $moments->sum('active'),
            'new' => (int) $sums->sum('new'),
            'leaving' => (int) $sums->sum('leaving'),
            'on_leave' => (int) $moments->sum('on_leave'),
        ];
    }

    /**
     * Only figures that can be added up over time.
     *
     * @param  list<PeriodFigures>  $periods
     * @return array{registration: string|null, course: string|null, total: string|null, royalty: string|null, new: int|null, leaving: int|null}
     */
    private static function totals(array $periods): array
    {
        $reported = collect($periods)->where('branches', '>', 0);

        if ($reported->isEmpty()) {
            return ['registration' => null, 'course' => null, 'total' => null, 'royalty' => null, 'new' => null, 'leaving' => null];
        }

        return [
            ...self::revenue(
                $reported->map(fn (array $period): BigDecimal => BigDecimal::of($period['registration'] ?? 0)),
                $reported->map(fn (array $period): BigDecimal => BigDecimal::of($period['course'] ?? 0)),
            ),
            'new' => (int) $reported->sum('new'),
            'leaving' => (int) $reported->sum('leaving'),
        ];
    }

    /**
     * @param  Collection<int, BigDecimal>  $registration
     * @param  Collection<int, BigDecimal>  $course
     * @return array{registration: string, course: string, total: string, royalty: string}
     */
    private static function revenue(Collection $registration, Collection $course): array
    {
        $registrationSum = BigDecimal::sum(...$registration->values());
        $courseSum = BigDecimal::sum(...$course->values());
        $total = $registrationSum->plus($courseSum);

        return [
            'registration' => (string) $registrationSum,
            'course' => (string) $courseSum,
            'total' => (string) $total,
            'royalty' => Royalty::of($total),
        ];
    }
}
