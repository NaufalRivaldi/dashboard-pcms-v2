<?php

namespace App\Support\Reports\Parsers;

use App\Models\MonthlyReport;

/**
 * Reads LA09, LA12 and LA13: one student per line. Only the number of students is kept.
 */
final class StudentsParser extends PartParser
{
    private const int REGISTRATION_NUMBER = 0;

    private const int STUDENT_NUMBER = 1;

    private const int COLUMNS = 25;

    private int $students = 0;

    protected function start(): void
    {
        $this->students = 0;
    }

    protected function minimumColumns(): int
    {
        return self::COLUMNS;
    }

    protected function parseLine(int $line, array $columns, MonthlyReport $report): void
    {
        $registrationNumber = $columns[self::REGISTRATION_NUMBER];
        $branchCode = $report->branch->code;

        if (! str_starts_with(strtoupper($registrationNumber), $branchCode)) {
            $this->addLineError($line, __('registration number ":number" does not belong to branch :branch.', [
                'number' => $registrationNumber,
                'branch' => $branchCode,
            ]));
        }

        if ($columns[self::STUDENT_NUMBER] === '') {
            $this->addLineError($line, __('the student number is empty.'));
        }

        $this->students++;
    }

    protected function rows(): array
    {
        return [];
    }

    protected function count(): int
    {
        return $this->students;
    }
}
