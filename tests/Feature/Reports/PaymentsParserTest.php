<?php

use App\Enums\PaymentType;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Support\Reports\ParsedFile;
use App\Support\Reports\Parsers\PaymentsParser;
use App\Support\Reports\ReportFileReader;

beforeEach(function () {
    app()->setLocale('en');
    $this->report = MonthlyReport::factory()->for(Branch::factory()->state(['code' => 'KMG']))->create(['period' => '2026-11-01']);
});

/**
 * @param  array<int, string>  $changes  Column number => value.
 * @return list<string>
 */
function paymentLine(array $changes = []): array
{
    return array_values(array_replace(
        array_fill(0, 14, ''),
        [0 => 'KMG-OR/26/11/001', 4 => '2', 10 => '150000', 13 => 'Ayu Contoh'],
        $changes,
    ));
}

function parsePayments(array $lines): ParsedFile
{
    return (new PaymentsParser)->parse($lines, test()->report);
}

test('reads the example file', function () {
    $file = parsePayments(ReportFileReader::read(file_get_contents(base_path('tests/Fixtures/reports/KMG-LA03-202611.CSV'))));

    expect($file->errors)->toBe([])
        ->and($file->count)->toBe(5)
        ->and($file->rows[0])->toBe([
            'type' => PaymentType::Registration, 'order_code' => 'KMG-OR/26/11/001', 'payer_name' => 'Ayu Contoh', 'amount' => '250000.00',
        ])
        ->and($file->rows[2]['payer_name'])->toBe('Citra Contoh; Dewi Contoh');
});

test('reads amounts exactly', function (string $text, string $amount) {
    expect(parsePayments([1 => paymentLine([10 => $text])])->rows[0]['amount'])->toBe($amount);
})->with([['0', '0.00'], ['150000.5', '150000.50'], ['150000.0000', '150000.00'], ['9999999999.99', '9999999999.99']]);

test('refuses a wrong value and names the line', function (array $changes, string $message) {
    $file = parsePayments([1 => paymentLine(), 7 => paymentLine($changes)]);

    expect($file->errors)->toBe(["Line 7: {$message}"]);
})->with([
    'other branch' => [[0 => 'TBT-OR/26/11/001'], 'order code "TBT-OR/26/11/001" belongs to branch TBT, but this report is for KMG.'],
    'other month' => [[0 => 'KMG-OR/26/10/001'], 'order code "KMG-OR/26/10/001" is for 10-2026, but this report is for 11-2026.'],
    'broken order code' => [[0 => 'KMG001'], 'order code "KMG001" is not valid, for example KMG-OR/26/11/001.'],
    'type' => [[4 => '3'], 'payment type "3" is not 1 (registration) or 2 (course).'],
    'negative amount' => [[10 => '-5'], '"-5" is not a valid amount.'],
    'thousands separator' => [[10 => '1.234'], '"1.234" is not a valid amount.'],
    'text amount' => [[10 => 'x'], '"x" is not a valid amount.'],
    'too large amount' => [[10 => '12345678901234'], '"12345678901234" is not a valid amount.'],
    'no payer' => [[13 => ''], 'the payer name is empty.'],
    'long payer' => [[13 => str_repeat('a', 256)], 'the payer name is longer than 255 characters.'],
]);

test('refuses a line with too few columns', function () {
    expect(parsePayments([1 => array_slice(paymentLine(), 0, 13)])->errors)
        ->toBe(['Line 1: found 13 columns, expected at least 14. Columns must be separated by semicolons.']);
});

test('refuses payments whose total cannot be stored', function () {
    $file = parsePayments(array_fill(1, 1001, paymentLine([10 => '9999999999'])));

    expect($file->errors)->toBe(['The payments add up to more than can be stored.']);
});

test('refuses an empty file', function () {
    expect(parsePayments([])->errors)->toBe(['The file is empty. If the number is really zero, enter it by hand.']);
});

test('refuses a line whose quotes would move the columns', function () {
    $file = parsePayments(ReportFileReader::read(
        'KMG-OR/26/11/001;"";"";"";"2";"Buku;"x";"";"";"";"450000.0000";"0.0000";"";"Budi";"0812"',
    ));

    expect($file->rows)->toBe([])
        ->and($file->errors)->toBe(['Line 1: a quotation mark is missing or in the wrong place.']);
});
