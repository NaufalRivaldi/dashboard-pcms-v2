<?php

namespace App\Support\OldData;

use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use Brick\Math\BigDecimal;
use Closure;
use Illuminate\Support\Collection;

/**
 * Copies the monthly totals of the old app as finished reports.
 *
 * @phpstan-import-type Summary from OldDatabase
 * @phpstan-import-type OldFile from OldDatabase
 * @phpstan-import-type Count from OldDatabase
 */
final readonly class MonthlyTotals
{
    private const array FIGURES = [
        'registration_revenue', 'course_revenue', 'active_students_count', 'new_students_count',
        'leaving_students_count', 'on_leave_students_count',
    ];

    public function __construct(private NewDatabase $new) {}

    public function import(OldDatabase $old, ImportReport $report, ReportRows $rows): void
    {
        $summaries = $old->summaries();
        $demoReports = $old->demoReports();

        $this->importReports($summaries, $report, $rows);

        $subjectCounts = $old->subjectCounts()->whereNotIn('parent_id', $demoReports);
        $this->new->insert('report_subject_counts', $this->countRows($summaries, $subjectCounts, $rows->subjectRows(...), $rows));
        $this->reportCounts('Subject counts', $summaries, $subjectCounts, $report, $rows);

        $educationCounts = $old->educationCounts()->whereNotIn('parent_id', $demoReports);
        $this->new->insert('report_education_counts', $this->countRows($summaries, $educationCounts, $rows->educationRows(...), $rows));
        $this->reportCounts('Education counts', $summaries, $educationCounts, $report, $rows);

        $this->importPayments($summaries, $old->files(), $report, $rows);
        $this->new->continueNumbering('monthly_reports');

        $report->count('Reports', $summaries->count());
        $report->count('Demo reports of 2021, not copied', count($demoReports));
        $report->count('Payment lines without a report, not copied', $old->paymentsWithoutFile());
    }

    /**
     * @param  Collection<int, Summary>  $summaries
     */
    private function importReports(Collection $summaries, ImportReport $report, ReportRows $rows): void
    {
        $reports = [];
        $parts = [];

        foreach ($summaries as $summary) {
            $label = $rows->label($summary);

            if (isset($reports[$label])) {
                throw new OldDataException("This month exists twice: {$label}.");
            }

            $this->ensureCorrect($summary, $rows);
            $reports[$label] = $this->reportRow($summary);

            foreach (ReportPartType::cases() as $type) {
                $parts[] = $rows->partRow($summary['id'], $type, $summary['created_by'], $summary['created_at']);
            }

            if (max($summary['new_students_count'], $summary['leaving_students_count'], $summary['on_leave_students_count']) > $summary['active_students_count']) {
                $report->list('More new, leaving or on-leave students than active ones', $label);
            }
        }

        $this->new->insert('monthly_reports', array_values($reports));
        $this->new->insert('report_parts', $parts);
    }

    /**
     * @param  Summary  $summary
     */
    private function ensureCorrect(array $summary, ReportRows $rows): void
    {
        $label = $rows->label($summary);

        $problem = match (true) {
            ! $rows->hasBranch($summary['branch_id']) => 'its branch does not exist',
            ! OldDatabase::isPossible($summary['month']) => 'the month is impossible',
            ! $rows->hasUser($summary['created_by']) => 'the user who made it does not exist',
            $summary['is_approved'] && ! $rows->hasUser($summary['approved_by']) => 'the user who approved it does not exist',
            array_any(self::FIGURES, fn (string $figure): bool => BigDecimal::of($summary[$figure])->isNegative()) => 'it has a negative number',
            default => null,
        };

        if ($problem !== null) {
            throw new OldDataException("The report {$label} cannot be copied: {$problem}.");
        }
    }

    /**
     * @param  Summary  $summary
     * @return array<string, mixed>
     */
    private function reportRow(array $summary): array
    {
        $isApproved = $summary['is_approved'];

        return [
            'id' => $summary['id'],
            'branch_id' => $summary['branch_id'],
            'period' => "{$summary['month']}-01",
            'status' => ($isApproved ? ReportStatus::Approved : ReportStatus::Submitted)->value,
            ...array_intersect_key($summary, array_flip(self::FIGURES)),
            'submitted_by' => $summary['created_by'],
            'submitted_at' => $summary['created_at'],
            'approved_by' => $isApproved ? $summary['approved_by'] : null,
            'approved_at' => $isApproved ? $summary['updated_at'] : null,
            'created_at' => $summary['created_at'],
            'updated_at' => $summary['updated_at'],
        ];
    }

    /**
     * @param  Collection<int, Summary>  $summaries
     * @param  Collection<int, Count>  $counts
     * @param  Closure(int, iterable<Count>, string): list<array<string, int|string>>  $toRows
     * @return list<array<string, int|string>>
     */
    private function countRows(Collection $summaries, Collection $counts, Closure $toRows, ReportRows $rows): array
    {
        $perReport = $counts->groupBy('parent_id');
        $countRows = [];

        foreach ($summaries as $id => $summary) {
            array_push($countRows, ...$toRows($id, $perReport->get($id, []), $rows->label($summary)));
        }

        return $countRows;
    }

    /**
     * @param  Collection<int, Summary>  $summaries
     * @param  Collection<int, Count>  $counts
     */
    private function reportCounts(string $heading, Collection $summaries, Collection $counts, ImportReport $report, ReportRows $rows): void
    {
        $report->count(
            "{$heading} without a report, not copied",
            $counts->reject(fn (array $count): bool => $summaries->has($count['parent_id'] ?? 0))->count(),
        );

        foreach ($summaries->diffKeys($counts->keyBy('parent_id')) as $summary) {
            $report->list("Reports without {$heading}", $rows->label($summary));
        }
    }

    /**
     * Payment lines are only worth keeping when they add up to the total of the report.
     *
     * @param  Collection<int, Summary>  $summaries
     * @param  Collection<int, OldFile>  $files
     */
    private function importPayments(Collection $summaries, Collection $files, ImportReport $report, ReportRows $rows): void
    {
        $summariesByMonth = $summaries->keyBy($rows->label(...));
        $seen = [];

        foreach ($files->where('type', ReportPartType::Payments) as $file) {
            $label = $rows->label($file);
            $summary = $summariesByMonth->get($label);

            if ($summary === null) {
                continue;
            }

            if (isset($seen[$label])) {
                throw new OldDataException("The payments of this month exist twice: {$label}.");
            }

            $seen[$label] = true;
            $payments = $rows->paymentRows($file, $summary['id']);

            if ($rows->revenue($payments) === ['registration_revenue' => $summary['registration_revenue'], 'course_revenue' => $summary['course_revenue']]) {
                $this->new->insert('report_payments', $payments);
            } else {
                $report->list('Payment lines that do not add up to the total of the report, not copied', $label);
            }
        }
    }
}
