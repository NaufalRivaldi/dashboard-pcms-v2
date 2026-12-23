<?php

namespace App\Actions\Reports;

use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\Reports\PartData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class StoreReportPart
{
    private const int ROWS_PER_INSERT = 500;

    /**
     * Replace one part of a draft with new content, together with the totals that follow from it.
     */
    public function handle(
        MonthlyReport $report,
        ReportPartType $type,
        ReportPartSource $source,
        User $user,
        PartData $data,
    ): void {
        DB::transaction(function () use ($report, $type, $source, $user, $data): void {
            $report = $report->lockDraft();

            match ($type) {
                ReportPartType::Payments => $this->replacePayments($report, $data),
                ReportPartType::Subjects => $this->replaceSubjects($report, $data),
                ReportPartType::EducationLevels => $this->replaceRows($report->educationCounts(), $this->countRows($data, 'education_level_id')),
                ReportPartType::NewStudents => $report->update(['new_students_count' => $data->count]),
                ReportPartType::LeavingStudents => $report->update(['leaving_students_count' => $data->count]),
                ReportPartType::OnLeaveStudents => $report->update(['on_leave_students_count' => $data->count]),
            };

            $report->parts()->where('type', $type)->delete();
            $report->parts()->create([
                'type' => $type,
                'source' => $source,
                'original_filename' => $data->filename,
                'user_id' => $user->id,
            ]);
        });
    }

    private function replacePayments(MonthlyReport $report, PartData $data): void
    {
        $this->replaceRows($report->payments(), $data->rows);

        if ($data->revenue === null) {
            $report->recalculateRevenue();

            return;
        }

        $report->update($data->revenue);
    }

    private function replaceSubjects(MonthlyReport $report, PartData $data): void
    {
        $this->replaceRows($report->subjectCounts(), $this->countRows($data, 'subject_id'));

        $report->update(['active_students_count' => $data->count]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function countRows(PartData $data, string $foreignKey): array
    {
        return array_map(
            fn (array $row): array => [$foreignKey => $row['id'], 'students_count' => $row['students_count']],
            $data->rows,
        );
    }

    /**
     * @param  HasMany<covariant Model, MonthlyReport>  $relation
     * @param  list<array<string, mixed>>  $rows
     */
    private function replaceRows(HasMany $relation, array $rows): void
    {
        $relation->delete();

        $parent = [$relation->getForeignKeyName() => $relation->getParentKey()];

        foreach (array_chunk($rows, self::ROWS_PER_INSERT) as $chunk) {
            $relation->getRelated()->newQuery()->insert(array_map(fn (array $row): array => [...$parent, ...$row], $chunk));
        }
    }
}
