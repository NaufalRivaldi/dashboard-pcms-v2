<?php

namespace App\Support\Reports\Parsers;

use App\Models\EducationLevel;
use App\Models\MonthlyReport;
use App\Models\Subject;
use App\Support\NameNormalizer;
use App\Support\Reports\SubjectMatcher;
use Closure;

/**
 * Reads LA06 and LA07: a subject or education level per line, followed by the students of twelve months.
 */
final class CountsParser extends PartParser
{
    private const int NAME = 1;

    private const int FIRST_MONTH = 2;

    private const int MONTHS = 12;

    /** @var array<int, int> Students per subject or education level id. */
    private array $students = [];

    /**
     * @param  Closure(string): (Subject|EducationLevel|null)  $find
     * @param  Closure(string): string  $unknownMessage
     */
    private function __construct(
        private readonly Closure $find,
        private readonly Closure $unknownMessage,
    ) {}

    public static function forSubjects(SubjectMatcher $matcher): self
    {
        return new self(
            $matcher->match(...),
            fn (string $name): string => __('":name" is not a known subject. Ask an Admin to add it.', ['name' => $name]),
        );
    }

    public static function forEducationLevels(): self
    {
        $levels = EducationLevel::query()->get(['id', 'name'])->keyBy('name');

        return new self(
            fn (string $name): ?EducationLevel => $levels->get(NameNormalizer::normalize($name)),
            fn (string $name): string => __('":name" is not a known education level. Ask an Admin to add it.', ['name' => $name]),
        );
    }

    protected function start(): void
    {
        $this->students = [];
    }

    protected function minimumColumns(): int
    {
        return self::FIRST_MONTH + self::MONTHS;
    }

    protected function parseLine(int $line, array $columns, MonthlyReport $report): void
    {
        $students = $this->studentsIn($line, $columns, $report->period->month);
        $name = $columns[self::NAME];

        if ($name === '') {
            $this->addLineError($line, __('the name is empty.'));

            return;
        }

        $record = ($this->find)($name);

        if ($record === null) {
            $this->addLineError($line, ($this->unknownMessage)($name));

            return;
        }

        if ($students > 0 && $record instanceof Subject && ! $record->is_active) {
            $this->addLineError($line, __('subject ":name" is inactive but has students. Contact an Admin.', ['name' => $record->name]));
        }

        if ($students > 0) {
            $this->students[$record->id] = ($this->students[$record->id] ?? 0) + $students;
        }
    }

    protected function rows(): array
    {
        return array_map(
            fn (int $id, int $students): array => ['id' => $id, 'students_count' => $students],
            array_keys($this->students),
            $this->students,
        );
    }

    protected function count(): int
    {
        return array_sum($this->students);
    }

    /**
     * Check all months, but return only the students of the report's month. Other months may be empty.
     *
     * @param  list<string>  $columns
     */
    private function studentsIn(int $line, array $columns, int $reportMonth): int
    {
        $students = 0;

        foreach (array_slice($columns, self::FIRST_MONTH, self::MONTHS) as $index => $value) {
            $month = $index + 1;

            if ($value === '' && $month !== $reportMonth) {
                continue;
            }

            if (preg_match('/^\d{1,6}$/D', $value) !== 1) {
                $this->addLineError($line, __('the number of students in month :month (":value") is not a valid number.', [
                    'month' => $month,
                    'value' => $value,
                ]));
            } elseif ($month === $reportMonth) {
                $students = (int) $value;
            }
        }

        return $students;
    }
}
