<?php

use App\Models\Branch;
use App\Models\EducationLevel;
use App\Models\MonthlyReport;
use App\Models\Subject;
use App\Support\Reports\Parsers\CountsParser;
use App\Support\Reports\ReportFileReader;
use App\Support\Reports\SubjectMatcher;
use Database\Seeders\LocalDevelopmentSeeder;

beforeEach(function () {
    app()->setLocale('en');
    $this->report = MonthlyReport::factory()->for(Branch::factory()->state(['code' => 'XYZ']))->create(['period' => '2026-11-01']);
    $this->parseSubjects = fn (array $lines) => CountsParser::forSubjects(app(SubjectMatcher::class))->parse($lines, $this->report);
});

/**
 * @param  array<int, string>  $months  Month number => value; other months are 1.
 * @return list<string>
 */
function countLine(string $name, array $months = []): array
{
    return ['1', $name, ...array_values(array_replace(array_fill(1, 12, '1'), $months))];
}

test('reads the example files with the seeded names', function () {
    $this->seed(LocalDevelopmentSeeder::class);
    $lines = fn (string $label): array => ReportFileReader::read(file_get_contents(base_path("tests/Fixtures/reports/KMG-{$label}-202611.CSV")));

    $subjects = ($this->parseSubjects)($lines('LA06'));
    $levels = CountsParser::forEducationLevels()->parse($lines('LA07'), $this->report);

    expect($subjects->errors)->toBe([])
        ->and($subjects->count)->toBe(46)
        ->and($subjects->rows)->toHaveCount(4)
        ->and($levels->errors)->toBe([])
        ->and($levels->count)->toBe(46)
        ->and($levels->rows)->toHaveCount(5);
});

test('reads only the month of the report', function () {
    $subject = Subject::factory()->create(['name' => 'BIOLA']);

    $file = ($this->parseSubjects)([1 => countLine('BIOLA', [11 => '7', 12 => ''])]);

    expect($file->rows)->toBe([['id' => $subject->id, 'students_count' => 7]])->and($file->count)->toBe(7);
});

test('refuses counts that are not numbers', function (array $months, string $message) {
    Subject::factory()->create(['name' => 'BIOLA']);

    expect(($this->parseSubjects)([3 => countLine('BIOLA', $months)])->errors)->toBe(["Line 3: {$message}"]);
})->with([
    'month missing' => [[11 => ''], 'the number of students in month 11 ("") is not a valid number.'],
    'another month' => [[2 => 'x'], 'the number of students in month 2 ("x") is not a valid number.'],
    'negative' => [[11 => '-1'], 'the number of students in month 11 ("-1") is not a valid number.'],
    'too large' => [[11 => '1000000'], 'the number of students in month 11 ("1000000") is not a valid number.'],
]);

test('adds lines of the same subject together', function () {
    $subject = Subject::factory()->create(['name' => 'BIOLA']);

    $file = ($this->parseSubjects)([1 => countLine('BIOLA', [11 => '5']), 2 => countLine('BIOLA WD', [11 => '3'])]);

    expect($file->rows)->toBe([['id' => $subject->id, 'students_count' => 8]]);
});

test('refuses unknown names even without students', function () {
    expect(($this->parseSubjects)([2 => countLine('GAMELAN', [11 => '0'])])->errors)
        ->toBe(['Line 2: "GAMELAN" is not a known subject. Ask an Admin to add it.'])
        ->and(CountsParser::forEducationLevels()->parse([2 => countLine('SMK')], $this->report)->errors)
        ->toBe(['Line 2: "SMK" is not a known education level. Ask an Admin to add it.'])
        ->and(($this->parseSubjects)([2 => countLine('')])->errors)->toBe(['Line 2: the name is empty.']);
});

test('accepts an inactive subject only without students', function () {
    Subject::factory()->inactive()->create(['name' => 'BIOLA']);

    expect(($this->parseSubjects)([1 => countLine('BIOLA', [11 => '0'])])->errors)->toBe([])
        ->and(($this->parseSubjects)([1 => countLine('BIOLA', [11 => '1'])])->errors)
        ->toBe(['Line 1: subject "BIOLA" is inactive but has students. Contact an Admin.']);
});

test('keeps no rows for zero students', function () {
    EducationLevel::factory()->create(['name' => 'SD']);

    $file = CountsParser::forEducationLevels()->parse([1 => countLine('SD', [11 => '0'])], $this->report);

    expect($file->rows)->toBe([])->and($file->count)->toBe(0)->and($file->errors)->toBe([]);
});
