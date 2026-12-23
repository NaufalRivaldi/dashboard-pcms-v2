<?php

use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Support\Reports\Parsers\StudentsParser;
use App\Support\Reports\ReportFileReader;

beforeEach(function () {
    app()->setLocale('en');
    $this->report = MonthlyReport::factory()->for(Branch::factory()->state(['code' => 'KMG']))->create();
});

test('counts the students of the example files', function (string $label, int $count) {
    $lines = ReportFileReader::read(file_get_contents(base_path("tests/Fixtures/reports/KMG-{$label}-202611.CSV")));

    $file = (new StudentsParser)->parse($lines, $this->report);

    expect($file->errors)->toBe([])->and($file->count)->toBe($count)->and($file->rows)->toBe([]);
})->with([['LA09', 3], ['LA12', 2], ['LA13', 1]]);

test('refuses lines that are not students of this branch', function (array $line, string $message) {
    expect((new StudentsParser)->parse([4 => $line], $this->report)->errors)->toBe(["Line 4: {$message}"]);
})->with([
    'too few columns' => [array_fill(0, 24, 'KMG1'), 'found 24 columns, expected at least 25. Columns must be separated by semicolons.'],
    'other branch' => [['TBT-1', ...array_fill(0, 24, 'x')], 'registration number "TBT-1" does not belong to branch KMG.'],
    'no student number' => [['KMG-1', ...array_fill(0, 24, '')], 'the student number is empty.'],
]);
