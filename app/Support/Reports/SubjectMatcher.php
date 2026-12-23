<?php

namespace App\Support\Reports;

use App\Models\Subject;
use App\Support\NameNormalizer;

/**
 * Finds the subject that a name in an exported file means. Branches write "VOKAL" for "VOCAL",
 * and add the schedule to the subject, as in "BIOLA WEEKEND HOBBY".
 */
final class SubjectMatcher
{
    private const string SCHEDULE_PATTERN = '/^(?:WEEKDAYS|WEEKDAY|WEEKEND|HOBBY|HOBY|WD|WE)+$/D';

    /** @var array<string, Subject>|null */
    private ?array $subjects = null;

    public function match(string $name): ?Subject
    {
        $name = NameNormalizer::normalize($name);

        return $this->subjects()[$name] ?? $this->matchWithSchedule($name);
    }

    private function matchWithSchedule(string $name): ?Subject
    {
        foreach ($this->subjects() as $subjectName => $subject) {
            // PHP turns a name of only digits into a number when it is an array key.
            $subjectName = (string) $subjectName;

            if (! str_starts_with($name, $subjectName)) {
                continue;
            }

            $schedule = str_replace(' ', '', substr($name, strlen($subjectName)));

            if (preg_match(self::SCHEDULE_PATTERN, $schedule) === 1) {
                return $subject;
            }
        }

        return null;
    }

    /**
     * Every name and spelling, the longest first so that "PIANO POP" is tried before "PIANO".
     *
     * @return array<string, Subject>
     */
    private function subjects(): array
    {
        if ($this->subjects !== null) {
            return $this->subjects;
        }

        $subjects = [];

        foreach (Subject::query()->with('aliases')->get() as $subject) {
            foreach ([$subject->name, ...$subject->aliases->pluck('name')] as $name) {
                $subjects[$name] = $subject;
            }
        }

        uksort($subjects, fn (int|string $a, int|string $b): int => strlen((string) $b) <=> strlen((string) $a));

        return $this->subjects = $subjects;
    }
}
