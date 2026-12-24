<?php

namespace App\Support\OldData;

use App\Enums\PaymentType;
use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Copies the monthly totals as reports, and the files of months without a total as drafts.
 *
 * @phpstan-import-type Summary from OldDatabase
 * @phpstan-import-type OldFile from OldDatabase
 * @phpstan-import-type Count from OldDatabase
 */
final class OldReports
{
    private const array FIGURES = [
        'registration_revenue', 'course_revenue', 'active_students_count', 'new_students_count',
        'leaving_students_count', 'on_leave_students_count',
    ];

    /** @var array<int, string> */
    private array $branchCodes = [];

    /** @var array<int, true> */
    private array $userIds = [];

    /** @var array<int, int> */
    private array $subjectIds = [];

    /** @var array<int, int> */
    private array $educationLevelIds = [];

    /** @var list<int> */
    private array $demoReports = [];

    public function __construct(private readonly NewDatabase $new) {}

    /**
     * @param  array<int, int>  $subjectIds  The new number of every old subject.
     */
    public function import(OldDatabase $old, ImportReport $report, array $subjectIds): void
    {
        $this->branchCodes = DB::table('branches')->pluck('code', 'id')->all();
        $this->userIds = array_fill_keys(DB::table('users')->pluck('id')->all(), true);
        $this->subjectIds = $subjectIds;
        $this->educationLevelIds = DB::table('education_levels')->pluck('id', 'id')->all();

        $this->demoReports = $old->demoReports();

        $summaries = $old->summaries();
        $files = $old->files();
        $this->ensureEachMonthOnce($summaries, $files);

        $this->importSummaries($old, $summaries, $files, $report);
        $this->new->continueNumbering('monthly_reports');
        $this->importDrafts($old, $summaries, $files, $report);

        $report->count('Reports', $summaries->count());
        $report->count('Demo reports of 2021, not copied', count($this->demoReports));
        $report->count('Payment lines without a report, not copied', $old->paymentsWithoutFile());
    }

    /**
     * @param  Collection<int, Summary>  $summaries
     * @param  Collection<int, OldFile>  $files
     */
    private function ensureEachMonthOnce(Collection $summaries, Collection $files): void
    {
        $seen = [];

        foreach ([...$summaries, ...$files] as $record) {
            $key = ($record['type'] ?? null)?->value.' '.$this->label($record);

            if (isset($seen[$key])) {
                throw new OldDataException("This month exists twice: {$this->label($record)}.");
            }

            $seen[$key] = true;
        }
    }

    /**
     * @param  Collection<int, Summary>  $summaries
     * @param  Collection<int, OldFile>  $files
     */
    private function importSummaries(OldDatabase $old, Collection $summaries, Collection $files, ImportReport $report): void
    {
        $reports = [];
        $parts = [];

        foreach ($summaries as $summary) {
            $this->ensureCorrect($summary);
            $reports[] = $this->reportRow($summary);

            foreach (ReportPartType::cases() as $type) {
                $parts[] = $this->partRow($summary['id'], $type, $summary['created_by'], $summary['created_at']);
            }

            if (max($summary['new_students_count'], $summary['leaving_students_count'], $summary['on_leave_students_count']) > $summary['active_students_count']) {
                $report->list('More new, leaving or on-leave students than active ones', $this->label($summary));
            }
        }

        $this->new->insert('monthly_reports', $reports);
        $this->new->insert('report_parts', $parts);
        $this->importSummaryCounts('report_subject_counts', 'subject_id', $old->subjectCounts(), $this->subjectIds, $summaries, $report, 'Subject counts');
        $this->importSummaryCounts('report_education_counts', 'education_level_id', $old->educationCounts(), $this->educationLevelIds, $summaries, $report, 'Education counts');
        $this->importSummaryPayments($old, $summaries, $files, $report);
    }

    /**
     * @param  Summary  $summary
     */
    private function ensureCorrect(array $summary): void
    {
        $label = $this->label($summary);

        $problem = match (true) {
            ! isset($this->branchCodes[$summary['branch_id']]) => 'its branch does not exist',
            ! OldDatabase::isPossible($summary['month']) => 'the month is impossible',
            ! isset($this->userIds[$summary['created_by']]) => 'the user who made it does not exist',
            $summary['is_approved'] && ! isset($this->userIds[$summary['approved_by'] ?? 0]) => 'the user who approved it does not exist',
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
     * @return array<string, mixed>
     */
    private function partRow(int $reportId, ReportPartType $type, int $userId, ?string $createdAt): array
    {
        return [
            'monthly_report_id' => $reportId,
            'type' => $type->value,
            'source' => ReportPartSource::Migrated->value,
            'user_id' => $userId,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    /**
     * @param  Collection<int, Count>  $counts
     * @param  array<int, int>  $recordIds
     * @param  Collection<int, Summary>  $summaries
     */
    private function importSummaryCounts(string $table, string $foreignKey, Collection $counts, array $recordIds, Collection $summaries, ImportReport $report, string $heading): void
    {
        [$known, $orphans] = $counts->partition(fn (array $count): bool => $summaries->has($count['parent_id'] ?? 0));
        $perReport = $known->groupBy('parent_id');
        $rows = [];

        foreach ($summaries as $id => $summary) {
            if (! $perReport->has($id)) {
                $report->list("Reports without {$heading}", $this->label($summary));

                continue;
            }

            array_push($rows, ...$this->countRows($id, $foreignKey, $perReport->get($id, []), $recordIds, $this->label($summary)));
        }

        $this->new->insert($table, $rows);
        $report->count("{$heading} without a report, not copied", $orphans->whereNotIn('parent_id', $this->demoReports)->count());
    }

    /**
     * Records that became one are added up.
     *
     * @param  iterable<Count>  $counts
     * @param  array<int, int>  $recordIds
     * @return list<array<string, int|string>>
     */
    private function countRows(int $reportId, string $foreignKey, iterable $counts, array $recordIds, string $label): array
    {
        $students = [];

        foreach ($counts as $count) {
            $recordId = $recordIds[$count['record_id'] ?? 0] ?? throw new OldDataException("The report {$label} counts students of something unknown.");

            if ($count['students_count'] < 0) {
                throw new OldDataException("The report {$label} cannot be copied: it has a negative number.");
            }

            $students[$recordId] = ($students[$recordId] ?? 0) + $count['students_count'];
        }

        return array_map(
            fn (int $recordId, int $count): array => ['monthly_report_id' => $reportId, $foreignKey => $recordId, 'students_count' => $count],
            array_keys($students),
            $students,
        );
    }

    /**
     * Payment lines are only worth keeping when they add up to the total that was approved.
     *
     * @param  Collection<int, Summary>  $summaries
     * @param  Collection<int, OldFile>  $files
     */
    private function importSummaryPayments(OldDatabase $old, Collection $summaries, Collection $files, ImportReport $report): void
    {
        $summariesByMonth = $summaries->keyBy($this->label(...));

        foreach ($files->where('type', ReportPartType::Payments) as $file) {
            $summary = $summariesByMonth->get($this->label($file));

            if ($summary === null) {
                continue;
            }

            $payments = $this->paymentRows($old, $file, $summary['id']);

            if ($this->revenue($payments) === ['registration_revenue' => $summary['registration_revenue'], 'course_revenue' => $summary['course_revenue']]) {
                $this->new->insert('report_payments', $payments);
            } else {
                $report->list('Payment lines that do not add up to the approved total, not copied', $this->label($summary));
            }
        }
    }

    /**
     * @param  Collection<int, Summary>  $summaries
     * @param  Collection<int, OldFile>  $files
     */
    private function importDrafts(OldDatabase $old, Collection $summaries, Collection $files, ImportReport $report): void
    {
        $finished = $summaries->keyBy($this->label(...));
        $subjectCounts = $old->subjectFileCounts()->groupBy('parent_id');
        $educationCounts = $old->educationFileCounts()->groupBy('parent_id');

        foreach ($files->groupBy($this->label(...))->diffKeys($finished)->sortKeys() as $label => $filesOfMonth) {
            $first = $filesOfMonth->firstOrFail();

            if (! OldDatabase::isPossible($first['month'])) {
                $report->list('Files of an impossible month, not copied', $label);

                continue;
            }

            if (! isset($this->branchCodes[$first['branch_id']]) || $filesOfMonth->contains(fn (array $file): bool => ! isset($this->userIds[$file['user_id']]))) {
                throw new OldDataException("The files of {$label} belong to an unknown branch or user.");
            }

            $this->importDraft($old, $label, $filesOfMonth, $subjectCounts, $educationCounts);
            $report->list('Unfinished months, copied as drafts', $label);
        }
    }

    /**
     * @param  Collection<int, OldFile>  $files
     * @param  Collection<int, Collection<int, Count>>  $subjectCounts
     * @param  Collection<int, Collection<int, Count>>  $educationCounts
     */
    private function importDraft(OldDatabase $old, string $label, Collection $files, Collection $subjectCounts, Collection $educationCounts): void
    {
        $first = $files->sortBy('created_at')->firstOrFail();
        $reportId = DB::table('monthly_reports')->insertGetId([
            'branch_id' => $first['branch_id'],
            'period' => "{$first['month']}-01",
            'status' => ReportStatus::Draft->value,
            'created_at' => $first['created_at'],
            'updated_at' => $files->max('created_at'),
        ]);
        $figures = [];

        foreach ($files as $file) {
            $this->new->insert('report_parts', [$this->partRow($reportId, $file['type'], $file['user_id'], $file['created_at'])]);

            if (($file['count'] ?? 0) < 0) {
                throw new OldDataException("The files of {$label} have a negative number.");
            }

            $figures += match ($file['type']) {
                ReportPartType::Payments => $this->importDraftPayments($old, $file, $reportId),
                ReportPartType::Subjects => ['active_students_count' => $this->importDraftCounts('report_subject_counts', 'subject_id', $reportId, $subjectCounts->get($file['id'], []), $this->subjectIds, $label)],
                ReportPartType::EducationLevels => $this->importDraftEducation($reportId, $educationCounts->get($file['id'], []), $label),
                ReportPartType::NewStudents => ['new_students_count' => $file['count']],
                ReportPartType::LeavingStudents => ['leaving_students_count' => $file['count']],
                ReportPartType::OnLeaveStudents => ['on_leave_students_count' => $file['count']],
            };
        }

        if ($figures !== []) {
            DB::table('monthly_reports')->where('id', $reportId)->update($figures);
        }
    }

    /**
     * @param  OldFile  $file
     * @return array{registration_revenue: string, course_revenue: string}
     */
    private function importDraftPayments(OldDatabase $old, array $file, int $reportId): array
    {
        $payments = $this->paymentRows($old, $file, $reportId);
        $this->new->insert('report_payments', $payments);

        return $this->revenue($payments);
    }

    /**
     * @param  iterable<Count>  $counts
     * @return array{}
     */
    private function importDraftEducation(int $reportId, iterable $counts, string $label): array
    {
        $this->importDraftCounts('report_education_counts', 'education_level_id', $reportId, $counts, $this->educationLevelIds, $label);

        return [];
    }

    /**
     * @param  iterable<Count>  $counts
     * @param  array<int, int>  $recordIds
     */
    private function importDraftCounts(string $table, string $foreignKey, int $reportId, iterable $counts, array $recordIds, string $label): int
    {
        $rows = $this->countRows($reportId, $foreignKey, $counts, $recordIds, $label);
        $this->new->insert($table, $rows);

        return (int) array_sum(array_column($rows, 'students_count'));
    }

    /**
     * @param  OldFile  $file
     * @return list<array{monthly_report_id: int, type: string, payer_name: string|null, amount: string}>
     */
    private function paymentRows(OldDatabase $old, array $file, int $reportId): array
    {
        return array_values($old->payments($file['id'])->map(function (array $payment) use ($file, $reportId): array {
            $type = PaymentType::fromFileCode($payment['type']);

            if ($type === null || BigDecimal::of($payment['amount'])->isNegative()) {
                throw new OldDataException("The payments of {$this->label($file)} have an unknown type or a negative amount.");
            }

            return ['monthly_report_id' => $reportId, 'type' => $type->value, 'payer_name' => $payment['payer_name'], 'amount' => $payment['amount']];
        })->all());
    }

    /**
     * @param  list<array{type: string, amount: string, ...}>  $payments
     * @return array{registration_revenue: string, course_revenue: string}
     */
    private function revenue(array $payments): array
    {
        $sums = [PaymentType::Registration->value => BigDecimal::of('0.00'), PaymentType::Course->value => BigDecimal::of('0.00')];

        foreach ($payments as ['type' => $type, 'amount' => $amount]) {
            $sums[$type] = $sums[$type]->plus($amount);
        }

        return [
            'registration_revenue' => (string) $sums[PaymentType::Registration->value],
            'course_revenue' => (string) $sums[PaymentType::Course->value],
        ];
    }

    /**
     * How a report is named in messages, for example "KMG 2024-03".
     *
     * @param  array{branch_id: int, month: string, ...}  $record
     */
    private function label(array $record): string
    {
        return ($this->branchCodes[$record['branch_id']] ?? "branch {$record['branch_id']}").' '.$record['month'];
    }
}
