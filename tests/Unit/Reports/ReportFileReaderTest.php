<?php

use App\Support\Reports\ReportFileReader;

test('splits lines into trimmed columns', function () {
    expect(ReportFileReader::read(" A ;\"B\";;C\n"))->toBe([1 => ['A', 'B', '', 'C']]);
});

test('ignores a byte order mark', function () {
    expect(ReportFileReader::read("\xEF\xBB\xBFA;B"))->toBe([1 => ['A', 'B']]);
});

test('understands every kind of line end and keeps line numbers', function (string $lineEnd) {
    expect(ReportFileReader::read(implode($lineEnd, ['A', '', 'B', '', ''])))->toBe([1 => ['A'], 3 => ['B']]);
})->with(["\r\n", "\r", "\n"]);

test('keeps a separator inside quotes', function () {
    expect(ReportFileReader::read('"A;B";C'))->toBe([1 => ['A;B', 'C']]);
});

test('reads letters of older windows programs', function () {
    expect(ReportFileReader::read("Ren\xE9e;1"))->toBe([1 => ['Renée', '1']]);
});

test('a line with misplaced quotes is unreadable, without affecting the next line', function (string $line) {
    expect(ReportFileReader::read("{$line}\nC;D"))->toBe([1 => null, 2 => ['C', 'D']]);
})->with(['"A;B', '"A;"B"', 'A;"B', '"A;"x";"B;"y"', '"A"B;C', ' "A;"B"']);

test('reads quotes that belong to a value', function (string $line, array $columns) {
    expect(ReportFileReader::read($line))->toBe([1 => $columns]);
})->with([
    ['"Budi ""Jr""";1', ['Budi "Jr"', '1']],
    ['Budi "Jr";1', ['Budi "Jr"', '1']],
    ['"";""', ['', '']],
    [' "A" ; "B;C"', ['A', 'B;C']],
]);

test('drops characters that a database cannot store', function () {
    expect(ReportFileReader::read("A\0B;C"))->toBe([1 => ['AB', 'C']]);
});
