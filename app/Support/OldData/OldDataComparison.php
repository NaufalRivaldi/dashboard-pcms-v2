<?php

namespace App\Support\OldData;

use App\Enums\ReportStatus;
use App\Support\Analysis\Money;
use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Reads the copied reports back and compares every one with the old app.
 *
 * @phpstan-import-type Summary from OldDatabase
 * @phpstan-import-type Count from OldDatabase
 */
final class OldDataComparison
{
    private const array FIGURES = [
        'registration_revenue' => 'Registration revenue',
        'course_revenue' => 'Course revenue',
        'active_students_count' => 'Active students',
        'new_students_count' => 'New students',
        'leaving_students_count' => 'Leaving students',
        'on_leave_students_count' => 'Students on leave',
        'subject_students' => 'Students per subject',
        'education_students' => 'Students per education level',
    ];

    private const int MAX_NAMED_REPORTS = 20;

    public function compare(OldDatabase $old, ImportReport $report): void
    {
        $oldReports = $this->oldReports($old);
        $newReports = $this->newReports();
        $different = [];

        foreach ($oldReports->keys()->merge($newReports->keys())->unique() as $id) {
            if ($oldReports->get($id) !== $newReports->get($id)) {
                $different[] = $this->label($oldReports->get($id) ?? $newReports->get($id) ?? []);
            }
        }

        if ($different !== []) {
            throw new OldDataException(count($different).' reports differ from the old app: '
                .implode(', ', array_slice($different, 0, self::MAX_NAMED_REPORTS)).'.');
        }

        $report->proven($oldReports->count(), $this->totalsPerYear($oldReports, $newReports));
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    private function oldReports(OldDatabase $old): Collection
    {
        $subjectStudents = $this->studentsPerReport($old->subjectCounts());
        $educationStudents = $this->studentsPerReport($old->educationCounts());
        $codes = $old->branches()->mapWithKeys(fn (stdClass $branch): array => [$branch->id => trim($branch->code)]);

        return $old->summaries()->map(fn (array $summary, int $id): array => $this->comparable(
            (string) $codes->get($summary['branch_id']),
            $summary['month'],
            $summary['is_approved'],
            [
                ...$summary,
                'subject_students' => $subjectStudents[$id] ?? 0,
                'education_students' => $educationStudents[$id] ?? 0,
            ],
        ));
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    private function newReports(): Collection
    {
        return DB::table('monthly_reports')
            ->join('branches', 'branches.id', '=', 'monthly_reports.branch_id')
            ->where('status', '<>', ReportStatus::Draft->value)
            ->select('monthly_reports.*', 'branches.code')
            ->selectSub($this->studentsOf('report_subject_counts'), 'subject_students')
            ->selectSub($this->studentsOf('report_education_counts'), 'education_students')
            ->get()
            ->mapWithKeys(fn (stdClass $row): array => [(int) $row->id => $this->comparable(
                $row->code,
                substr($row->period, 0, 7),
                $row->status === ReportStatus::Approved->value,
                (array) $row,
            )]);
    }

    private function studentsOf(string $table): Builder
    {
        return DB::table($table)
            ->whereColumn('monthly_report_id', 'monthly_reports.id')
            ->selectRaw('coalesce(sum(students_count), 0)');
    }

    /**
     * @param  Collection<int, Count>  $counts
     * @return array<int, int>
     */
    private function studentsPerReport(Collection $counts): array
    {
        $students = [];

        foreach ($counts as $count) {
            $id = $count['parent_id'] ?? 0;
            $students[$id] = ($students[$id] ?? 0) + $count['students_count'];
        }

        return $students;
    }

    /**
     * @param  array<string, mixed>  $figures
     * @return array<string, string>
     */
    private function comparable(string $branch, string $month, bool $isApproved, array $figures): array
    {
        $comparable = ['branch' => $branch, 'month' => $month, 'is_approved' => $isApproved ? 'yes' : 'no'];

        foreach (array_keys(self::FIGURES) as $figure) {
            $comparable[$figure] = str_ends_with($figure, '_revenue')
                ? (string) Money::fromSum($figures[$figure])
                : (string) (int) $figures[$figure];
        }

        return $comparable;
    }

    /**
     * @param  Collection<int, array<string, string>>  $oldReports
     * @param  Collection<int, array<string, string>>  $newReports
     * @return list<array{year: string, figure: string, old: string, new: string}>
     */
    private function totalsPerYear(Collection $oldReports, Collection $newReports): array
    {
        $year = fn (array $report): string => substr($report['month'], 0, 4);
        $newPerYear = $newReports->groupBy($year);
        $totals = [];

        foreach ($oldReports->groupBy($year)->sortKeys() as $yearNumber => $oldOfYear) {
            $newOfYear = $newPerYear->get($yearNumber, new Collection);
            $totals[] = ['year' => (string) $yearNumber, 'figure' => 'Reports', 'old' => (string) $oldOfYear->count(), 'new' => (string) $newOfYear->count()];

            foreach (self::FIGURES as $figure => $label) {
                $totals[] = ['year' => (string) $yearNumber, 'figure' => $label, 'old' => $this->sum($oldOfYear, $figure), 'new' => $this->sum($newOfYear, $figure)];
            }
        }

        return $totals;
    }

    /**
     * @param  Collection<int, array<string, string>>  $reports
     */
    private function sum(Collection $reports, string $figure): string
    {
        return (string) $reports->reduce(
            fn (BigDecimal $sum, array $report): BigDecimal => $sum->plus($report[$figure]),
            BigDecimal::zero(),
        );
    }

    /**
     * @param  array<string, string>  $report
     */
    private function label(array $report): string
    {
        return ($report['branch'] ?? '').' '.($report['month'] ?? '');
    }
}
