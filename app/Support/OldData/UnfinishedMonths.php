<?php

namespace App\Support\OldData;

use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Copies the uploaded files of months without a total as drafts.
 *
 * @phpstan-import-type OldFile from OldDatabase
 * @phpstan-import-type Count from OldDatabase
 */
final readonly class UnfinishedMonths
{
    public function __construct(private NewDatabase $new) {}

    public function import(OldDatabase $old, ImportReport $report, ReportRows $rows): void
    {
        $finished = $old->summaries()->keyBy($rows->label(...));
        $subjectCounts = $old->subjectFileCounts()->groupBy('parent_id');
        $educationCounts = $old->educationFileCounts()->groupBy('parent_id');

        foreach ($old->files()->groupBy($rows->label(...))->diffKeys($finished)->sortKeys() as $label => $files) {
            if (! OldDatabase::isPossible($files->firstOrFail()['month'])) {
                $report->list('Files of an impossible month, not copied', $label);

                continue;
            }

            $this->ensureCorrect($files, $label, $rows);
            $this->importDraft($files, $label, $subjectCounts, $educationCounts, $rows);
            $report->list('Unfinished months, copied as drafts', $label);
        }
    }

    /**
     * @param  Collection<int, OldFile>  $files
     */
    private function ensureCorrect(Collection $files, string $label, ReportRows $rows): void
    {
        $problem = match (true) {
            $files->duplicates('type')->isNotEmpty() => 'one of them exists twice',
            $files->contains(fn (array $file): bool => ! $rows->hasBranch($file['branch_id'])) => 'their branch does not exist',
            $files->contains(fn (array $file): bool => ! $rows->hasUser($file['user_id'])) => 'their user does not exist',
            $files->contains(fn (array $file): bool => ($file['count'] ?? 0) < 0) => 'they have a negative number',
            default => null,
        };

        if ($problem !== null) {
            throw new OldDataException("The files of {$label} cannot be copied: {$problem}.");
        }
    }

    /**
     * @param  Collection<int, OldFile>  $files
     * @param  Collection<array-key, Collection<int, Count>>  $subjectCounts
     * @param  Collection<array-key, Collection<int, Count>>  $educationCounts
     */
    private function importDraft(Collection $files, string $label, Collection $subjectCounts, Collection $educationCounts, ReportRows $rows): void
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
            $this->new->insert('report_parts', [$rows->partRow($reportId, $file['type'], $file['user_id'], $file['created_at'])]);

            $figures += match ($file['type']) {
                ReportPartType::Payments => $this->importPayments($rows->paymentRows($file, $reportId), $rows),
                ReportPartType::Subjects => $this->importSubjects($rows->subjectRows($reportId, $subjectCounts->get($file['id'], []), $label)),
                ReportPartType::EducationLevels => $this->importEducation($rows->educationRows($reportId, $educationCounts->get($file['id'], []), $label)),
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
     * @param  list<array{monthly_report_id: int, type: string, payer_name: string|null, amount: string}>  $payments
     * @return array{registration_revenue: string, course_revenue: string}
     */
    private function importPayments(array $payments, ReportRows $rows): array
    {
        $this->new->insert('report_payments', $payments);

        return $rows->revenue($payments);
    }

    /**
     * @param  list<array<string, int|string>>  $subjects
     * @return array{active_students_count: int}
     */
    private function importSubjects(array $subjects): array
    {
        $this->new->insert('report_subject_counts', $subjects);

        return ['active_students_count' => (int) array_sum(array_column($subjects, 'students_count'))];
    }

    /**
     * A report has no total of its own for education levels.
     *
     * @param  list<array<string, int|string>>  $levels
     * @return array{}
     */
    private function importEducation(array $levels): array
    {
        $this->new->insert('report_education_counts', $levels);

        return [];
    }
}
