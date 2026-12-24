<?php

namespace App\Support\OldData;

use App\Enums\ReportStatus;
use App\Support\Analysis\Money;
use App\Support\NameNormalizer;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Reads the copied reports back and compares every one with the old app. The totals per year come from
 * the old database itself, so that a report that was read wrongly is noticed too.
 *
 * @phpstan-import-type Count from OldDatabase
 *
 * @phpstan-type Comparable array{
 *     label: string, year: string, is_approved: bool, figures: array<string, string>, students: array<string, array<string, int>>,
 *     submitted: array{int|null, string|null}, approved: array{int|null, string|null},
 * }
 */
final class OldDataComparison
{
    private const array FIGURES = [
        'reports' => 'Reports',
        'approved' => 'Approved reports',
        'registration_revenue' => 'Registration revenue',
        'course_revenue' => 'Course revenue',
        'active_students_count' => 'Active students',
        'new_students_count' => 'New students',
        'leaving_students_count' => 'Leaving students',
        'on_leave_students_count' => 'Students on leave',
    ];

    private const int MAX_NAMED_REPORTS = 20;

    public function compare(OldDatabase $old, ImportReport $report): void
    {
        $oldReports = $this->oldReports($old);
        $newReports = $this->newReports();
        $different = [];

        foreach ($oldReports->union($newReports) as $id => $oldOrNew) {
            if ($oldReports->get($id) !== $newReports->get($id)) {
                $different[] = $oldOrNew['label'];
            }
        }

        if ($different !== []) {
            throw new OldDataException(count($different).' reports differ from the old app: '
                .implode(', ', array_slice($different, 0, self::MAX_NAMED_REPORTS)).'.');
        }

        $report->proven($newReports->count(), $this->totalsPerYear($old, $newReports));
    }

    /**
     * @return Collection<int, Comparable>
     */
    private function oldReports(OldDatabase $old): Collection
    {
        $codes = $old->branches()->mapWithKeys(fn (stdClass $branch): array => [$branch->id => trim($branch->code)]);
        $subjects = $this->oldStudents($old->subjectCounts(), $old->subjects());
        $levels = $this->oldStudents($old->educationCounts(), $old->educationLevels());

        return $old->summaries()->map(fn (array $summary, int $id): array => $this->comparable(
            $codes->get($summary['branch_id']).' '.$summary['month'],
            $summary['is_approved'],
            $summary,
            ['subjects' => $subjects[$id] ?? [], 'education_levels' => $levels[$id] ?? []],
            [$summary['created_by'], $summary['created_at']],
            $summary['is_approved'] ? [$summary['approved_by'], $summary['updated_at']] : [null, null],
        ));
    }

    /**
     * @return Collection<int, Comparable>
     */
    private function newReports(): Collection
    {
        $subjects = $this->newStudents('report_subject_counts', 'subjects', 'subject_id');
        $levels = $this->newStudents('report_education_counts', 'education_levels', 'education_level_id');

        return DB::table('monthly_reports')
            ->join('branches', 'branches.id', '=', 'monthly_reports.branch_id')
            ->where('status', '<>', ReportStatus::Draft->value)
            ->get(['monthly_reports.*', 'branches.code'])
            ->mapWithKeys(fn (stdClass $row): array => [(int) $row->id => $this->comparable(
                $row->code.' '.substr($row->period, 0, 7),
                $row->status === ReportStatus::Approved->value,
                (array) $row,
                ['subjects' => $subjects[$row->id] ?? [], 'education_levels' => $levels[$row->id] ?? []],
                [$row->submitted_by, $row->submitted_at],
                [$row->approved_by, $row->approved_at],
            )]);
    }

    /**
     * Students per report and name.
     *
     * @param  Collection<int, Count>  $counts
     * @param  Collection<int, stdClass>  $records
     * @return array<int, array<string, int>>
     */
    private function oldStudents(Collection $counts, Collection $records): array
    {
        $names = $records->mapWithKeys(fn (stdClass $record): array => [$record->id => NameNormalizer::normalize($record->name)]);
        $students = [];

        foreach ($counts as $count) {
            $name = (string) $names->get($count['record_id'] ?? 0);
            $students[$count['parent_id'] ?? 0][$name] = ($students[$count['parent_id'] ?? 0][$name] ?? 0) + $count['students_count'];
        }

        return $students;
    }

    /**
     * @return array<int, array<string, int>>
     */
    private function newStudents(string $table, string $recordTable, string $foreignKey): array
    {
        $students = [];

        foreach (DB::table($table)->join($recordTable, "{$recordTable}.id", '=', $foreignKey)->get(['monthly_report_id', 'name', 'students_count']) as $row) {
            $students[$row->monthly_report_id][$row->name] = (int) $row->students_count;
        }

        return $students;
    }

    /**
     * @param  array<string, mixed>  $figures
     * @param  array<string, array<string, int>>  $students
     * @param  array{int|null, string|null}  $submitted
     * @param  array{int|null, string|null}  $approved
     * @return Comparable
     */
    private function comparable(string $label, bool $isApproved, array $figures, array $students, array $submitted, array $approved): array
    {
        foreach ($students as &$studentsPerName) {
            ksort($studentsPerName, SORT_STRING);
        }

        return [
            'label' => $label,
            'year' => substr($label, -7, 4),
            'is_approved' => $isApproved,
            'figures' => [
                'reports' => '1',
                'approved' => $isApproved ? '1' : '0',
                'registration_revenue' => (string) Money::fromSum($figures['registration_revenue']),
                'course_revenue' => (string) Money::fromSum($figures['course_revenue']),
                'active_students_count' => (string) $figures['active_students_count'],
                'new_students_count' => (string) $figures['new_students_count'],
                'leaving_students_count' => (string) $figures['leaving_students_count'],
                'on_leave_students_count' => (string) $figures['on_leave_students_count'],
            ],
            'students' => $students,
            'submitted' => $submitted,
            'approved' => $approved,
        ];
    }

    /**
     * @param  Collection<int, Comparable>  $newReports
     * @return list<array{year: string, figure: string, old: string, new: string}>
     */
    private function totalsPerYear(OldDatabase $old, Collection $newReports): array
    {
        $oldPerYear = $old->totalsPerYear();
        $newPerYear = $newReports->groupBy('year');
        $totals = [];

        foreach ($newPerYear->keys()->merge(array_keys($oldPerYear))->unique()->sort() as $year) {
            foreach (self::FIGURES as $figure => $label) {
                $oldTotal = $oldPerYear[$year][$figure] ?? '0';
                $newTotal = $this->sum($newPerYear->get($year, new Collection), $figure);

                if (! BigDecimal::of($oldTotal)->isEqualTo($newTotal)) {
                    throw new OldDataException("{$label} of {$year} differ from the old app: {$oldTotal} became {$newTotal}.");
                }

                $totals[] = ['year' => (string) $year, 'figure' => $label, 'old' => $oldTotal, 'new' => $newTotal];
            }
        }

        return $totals;
    }

    /**
     * @param  Collection<int, Comparable>  $reports
     */
    private function sum(Collection $reports, string $figure): string
    {
        return (string) $reports->reduce(
            fn (BigDecimal $sum, array $report): BigDecimal => $sum->plus($report['figures'][$figure]),
            BigDecimal::zero(),
        );
    }
}
