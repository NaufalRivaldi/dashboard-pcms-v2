<?php

namespace App\Support\OldData;

use App\Enums\PaymentType;
use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/**
 * Turns old counts and payments into rows of a report, and knows what a report may refer to.
 *
 * @phpstan-import-type OldFile from OldDatabase
 * @phpstan-import-type Count from OldDatabase
 */
final readonly class ReportRows
{
    /**
     * @param  array<int, string>  $branchCodes
     * @param  array<int, int>  $userIds
     * @param  array<int, int>  $subjectIds  The new number of every old subject.
     * @param  array<int, int>  $educationLevelIds
     */
    private function __construct(
        private OldDatabase $old,
        private array $branchCodes,
        private array $userIds,
        private array $subjectIds,
        private array $educationLevelIds,
    ) {}

    /**
     * @param  array<int, int>  $subjectIds
     */
    public static function for(OldDatabase $old, array $subjectIds): self
    {
        return new self(
            $old,
            DB::table('branches')->pluck('code', 'id')->all(),
            DB::table('users')->pluck('id', 'id')->all(),
            $subjectIds,
            DB::table('education_levels')->pluck('id', 'id')->all(),
        );
    }

    public function hasBranch(int $id): bool
    {
        return isset($this->branchCodes[$id]);
    }

    public function hasUser(?int $id): bool
    {
        return $id !== null && isset($this->userIds[$id]);
    }

    /**
     * @return array<string, mixed>
     */
    public function partRow(int $reportId, ReportPartType $type, int $userId, ?string $createdAt): array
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
     * @param  iterable<Count>  $counts
     * @return list<array<string, int|string>>
     */
    public function subjectRows(int $reportId, iterable $counts, string $label): array
    {
        return $this->countRows($reportId, 'subject_id', $counts, $this->subjectIds, $label);
    }

    /**
     * @param  iterable<Count>  $counts
     * @return list<array<string, int|string>>
     */
    public function educationRows(int $reportId, iterable $counts, string $label): array
    {
        return $this->countRows($reportId, 'education_level_id', $counts, $this->educationLevelIds, $label);
    }

    /**
     * @param  OldFile  $file
     * @return list<array{monthly_report_id: int, type: string, payer_name: string|null, amount: string}>
     */
    public function paymentRows(array $file, int $reportId): array
    {
        return array_values($this->old->payments($file['id'])->map(function (array $payment) use ($file, $reportId): array {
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
    public function revenue(array $payments): array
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
    public function label(array $record): string
    {
        return ($this->branchCodes[$record['branch_id']] ?? "branch {$record['branch_id']}").' '.$record['month'];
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
}
