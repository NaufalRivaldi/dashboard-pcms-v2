<?php

use App\Models\Subject;
use App\Models\SubjectAlias;
use App\Support\Reports\SubjectMatcher;

beforeEach(function () {
    foreach (['BIOLA', 'PIANO KLASIK', 'PIANO', 'PIANO POP', 'HOBY'] as $name) {
        Subject::factory()->create(['name' => $name]);
    }
    Subject::factory()->has(SubjectAlias::factory()->state(['name' => 'VOKAL']), 'aliases')->create(['name' => 'VOCAL']);
});

test('finds a subject by name, spelling or schedule', function (string $name, string $subject) {
    expect(app(SubjectMatcher::class)->match($name)?->name)->toBe($subject);
})->with([
    ['# biola', 'BIOLA'], ['VOKAL', 'VOCAL'], ['HOBY', 'HOBY'],
    ['PIANO KLASIK WD', 'PIANO KLASIK'], ['PIANO-KLASIK WEEKDAYS', 'PIANO KLASIK'], ['BIOLA WEEKEND HOBBY', 'BIOLA'],
    ['VOKAL WE', 'VOCAL'], ['PIANO POP WD', 'PIANO POP'], ['PIANO WD', 'PIANO'],
]);

test('does not guess', function (string $name) {
    expect(app(SubjectMatcher::class)->match($name))->toBeNull();
})->with(['BIOLA X', 'WEEKEND', 'BIOLA WEEKEND X', 'XBIOLA', '']);
