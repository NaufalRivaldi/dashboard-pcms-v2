<?php

namespace App\Support\Analysis;

use App\Models\EducationLevel;
use App\Models\MonthlyReport;
use App\Models\Subject;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Students per subject and per education level, counted separately per period or per branch.
 *
 * @phpstan-type BreakdownRow array{id: int, name: string, counts: array<int|string, int|null>}
 */
final readonly class StudentBreakdown
{
    /**
     * @param  Builder<MonthlyReport>  $reports
     * @param  literal-string  $column  The column of a report that separates the counts.
     * @param  Closure(string): string  $keyOf  Turns a value of that column into the key of its count.
     * @param  array<int|string, int|null>  $emptyCounts  The count per key when nobody was counted.
     */
    public function __construct(
        private Builder $reports,
        private string $column,
        private Closure $keyOf,
        private array $emptyCounts,
    ) {}

    /**
     * @return Collection<int, BreakdownRow>
     */
    public function subjects(): Collection
    {
        /** @var Collection<int, string> $names */
        $names = Subject::query()->orderBy('name')->pluck('name', 'id');

        return $this->rows('report_subject_counts', 'subject_id', $names);
    }

    /**
     * @return Collection<int, BreakdownRow>
     */
    public function educationLevels(): Collection
    {
        /** @var Collection<int, string> $names */
        $names = EducationLevel::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id');

        return $this->rows('report_education_counts', 'education_level_id', $names);
    }

    /**
     * @param  literal-string  $table
     * @param  literal-string  $foreignKey
     * @param  Collection<int, string>  $names  In the order in which the rows are listed.
     * @return Collection<int, BreakdownRow>
     */
    private function rows(string $table, string $foreignKey, Collection $names): Collection
    {
        $sums = DB::table($table)
            ->joinSub($this->reports->clone()->select(['id', $this->column]), 'reports', 'reports.id', '=', "{$table}.monthly_report_id")
            ->groupBy("{$table}.{$foreignKey}", "reports.{$this->column}")
            ->havingRaw("sum({$table}.students_count) > 0")
            ->selectRaw("{$table}.{$foreignKey} as record_id, reports.{$this->column} as separator, sum({$table}.students_count) as students")
            ->get();

        /** @var array<int, array<int|string, int>> $counts */
        $counts = [];

        foreach ($sums as $sum) {
            $key = ($this->keyOf)((string) $sum->separator);
            $counts[$sum->record_id][$key] = ($counts[$sum->record_id][$key] ?? 0) + (int) $sum->students;
        }

        return $names
            ->filter(fn (string $name, int $id): bool => isset($counts[$id]))
            ->map(fn (string $name, int $id): array => [
                'id' => $id,
                'name' => $name,
                'counts' => array_replace($this->emptyCounts, $counts[$id]),
            ])
            ->values();
    }
}
