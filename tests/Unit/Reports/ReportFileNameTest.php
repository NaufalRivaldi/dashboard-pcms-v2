<?php

use App\Support\Reports\ReportFileName;

test('reads the branch, report and month', function () {
    $name = ReportFileName::parse('kmg-la03-202611.csv');

    expect($name)->not->toBeNull()
        ->and($name->branchCode)->toBe('KMG')
        ->and($name->label)->toBe('LA03')
        ->and($name->period->toDateString())->toBe('2026-11-01');
});

test('refuses names in another form', function (string $name) {
    expect(ReportFileName::parse($name))->toBeNull();
})->with([
    'KMG-LA03-202613.CSV', 'KMG-LA03-202600.CSV', 'KMG_LA03_202611.CSV', 'KMG-LA03-202611.xlsx',
    'KMG-LA03-202611 (1).CSV', "KMG-LA03-202611.CSV\n", '',
]);
