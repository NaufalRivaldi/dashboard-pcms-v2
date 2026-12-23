<?php

use App\Support\NameNormalizer;

test('names are reduced to one form', function (string $name, string $expected) {
    expect(NameNormalizer::normalize($name))->toBe($expected);
})->with([
    ['# biola', 'BIOLA'],
    ['GITAR--KLASIK', 'GITAR KLASIK'],
    ['  piano   pop ', 'PIANO POP'],
    ['-vocal-', 'VOCAL'],
    ['é', 'É'],
    ['#', ''],
]);
