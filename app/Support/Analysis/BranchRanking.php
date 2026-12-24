<?php

namespace App\Support\Analysis;

use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\Reports\Royalty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use stdClass;

/**
 * The branches with the highest or lowest figures. Only branches with an approved report in the period take part.
 *
 * @phpstan-import-type BreakdownRow from StudentBreakdown
 *
 * @phpstan-type RevenueEntry array{code: string, name: string, months: int, registration: string, course: string, total: string, royalty: string}
 * @phpstan-type StudentEntry array{code: string, name: string, months: int, active: int, new: int, leaving: int, on_leave: int}
 * @phpstan-type Ranking array{
 *     participants: int,
 *     revenue: list<RevenueEntry>,
 *     students: list<StudentEntry>,
 *     subjects: list<BreakdownRow>,
 *     education_levels: list<BreakdownRow>,
 * }
 */
final readonly class BranchRanking
{
    private const int SIZE = 5;

    /**
     * @param  Builder<MonthlyReport>  $reports
     * @param  Builder<MonthlyReport>  $latestReports
     */
    private function __construct(
        private Builder $reports,
        private Builder $latestReports,
        private bool $isTop,
    ) {}

    /**
     * @return Ranking
     */
    public static function for(User $user, AnalysisRange $period, bool $isTop): array
    {
        $reports = MonthlyReport::query()->countedFor($user)->whereBetween('monthly_reports.period', $period->bounds());
        $ranking = new self($reports, LatestReports::of($reports, $period), $isTop);
        $students = $ranking->students();
        $breakdown = $ranking->breakdownOf($students);

        return [
            'participants' => $reports->clone()->distinct()->count('branch_id'),
            'revenue' => $ranking->revenue(),
            'students' => array_values($students->map(fn (stdClass $entry): array => [
                'code' => $entry->code,
                'name' => $entry->name,
                'months' => (int) $entry->months,
                'active' => (int) $entry->active,
                'new' => (int) $entry->new,
                'leaving' => (int) $entry->leaving,
                'on_leave' => (int) $entry->on_leave,
            ])->all()),
            'subjects' => array_values($breakdown->subjects()->all()),
            'education_levels' => array_values($breakdown->educationLevels()->all()),
        ];
    }

    /**
     * @return list<RevenueEntry>
     */
    private function revenue(): array
    {
        $entries = $this->reports->clone()->toBase()
            ->join('branches', 'branches.id', '=', 'monthly_reports.branch_id')
            ->groupBy('branches.id', 'branches.code', 'branches.name')
            ->select(['branches.code', 'branches.name'])
            ->selectRaw('count(*) as months, sum(registration_revenue) as registration, sum(course_revenue) as course')
            ->orderByRaw('sum(registration_revenue) + sum(course_revenue) '.$this->direction())
            ->orderBy('branches.code')
            ->limit(self::SIZE)
            ->get();

        return array_values($entries->map(function (stdClass $entry): array {
            $registration = Money::fromSum($entry->registration);
            $course = Money::fromSum($entry->course);
            $total = $registration->plus($course);

            return [
                'code' => $entry->code,
                'name' => $entry->name,
                'months' => (int) $entry->months,
                'registration' => (string) $registration,
                'course' => (string) $course,
                'total' => (string) $total,
                'royalty' => Royalty::of($total),
            ];
        })->all());
    }

    /**
     * Ranked by the active students of the latest report. New and leaving students are those of the whole period.
     *
     * @return Collection<int, stdClass>
     */
    private function students(): Collection
    {
        $sums = $this->reports->clone()->toBase()
            ->groupBy('branch_id')
            ->selectRaw('branch_id, count(*) as months, sum(new_students_count) as new_students, sum(leaving_students_count) as leaving_students');

        return $this->latestReports->clone()->toBase()
            ->join('branches', 'branches.id', '=', 'monthly_reports.branch_id')
            ->joinSub($sums, 'sums', 'sums.branch_id', '=', 'monthly_reports.branch_id')
            ->select([
                'monthly_reports.id as report_id', 'branches.id as branch_id', 'branches.code', 'branches.name',
                'sums.months', 'sums.new_students as new', 'sums.leaving_students as leaving',
                'monthly_reports.active_students_count as active', 'monthly_reports.on_leave_students_count as on_leave',
            ])
            ->orderBy('monthly_reports.active_students_count', $this->direction())
            ->orderBy('branches.code')
            ->limit(self::SIZE)
            ->get();
    }

    /**
     * @param  Collection<int, stdClass>  $students
     */
    private function breakdownOf(Collection $students): StudentBreakdown
    {
        $codes = $students->pluck('code', 'branch_id');

        return new StudentBreakdown(
            MonthlyReport::query()->whereKey($students->pluck('report_id')->all()),
            'branch_id',
            fn (string $branchId): string => (string) $codes[(int) $branchId],
            array_fill_keys($codes->all(), 0),
        );
    }

    /**
     * @return 'asc'|'desc'
     */
    private function direction(): string
    {
        return $this->isTop ? 'desc' : 'asc';
    }
}
