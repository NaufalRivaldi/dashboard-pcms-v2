<?php

use Illuminate\Support\Arr;
use Symfony\Component\Finder\Finder;

const QUOTED_TEXT = '(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")';

/**
 * @return array<string, string>
 */
function indonesianTranslations(): array
{
    return json_decode(file_get_contents(__DIR__.'/../../lang/id.json'), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @return list<string>
 */
function indonesianGroupKeys(): array
{
    $keys = [];

    foreach (Finder::create()->files()->in(__DIR__.'/../../lang/id')->name('*.php') as $file) {
        $group = $file->getFilenameWithoutExtension();

        foreach (array_keys(Arr::dot(require $file->getPathname())) as $key) {
            $keys[] = "{$group}.{$key}";
        }
    }

    return $keys;
}

/**
 * @return list<string>
 */
function translationKeysIn(Finder $files, string $functions): array
{
    $keys = [];

    foreach ($files as $file) {
        preg_match_all("/(?<![\\w.\$>])(?:{$functions})\\(\\s*".QUOTED_TEXT.'/s', $file->getContents(), $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $keys[] = stripslashes($match[1] !== '' ? $match[1] : $match[2]);
        }
    }

    return $keys;
}

test('every text used in the code has an indonesian translation', function () {
    $frontend = Finder::create()->files()->in(__DIR__.'/../../resources/js')
        ->exclude(['actions', 'routes', 'wayfinder'])->name(['*.ts', '*.tsx']);
    $backend = Finder::create()->files()->in([__DIR__.'/../../app', __DIR__.'/../../resources/views'])->name('*.php');

    $used = [...translationKeysIn($frontend, 't|translatable'), ...translationKeysIn($backend, '__')];
    $missing = array_diff($used, array_keys(indonesianTranslations()), indonesianGroupKeys());

    expect($used)->not->toBeEmpty()
        ->and(array_values(array_unique($missing)))->toBe([]);
});

test('translations keep their placeholders', function () {
    $broken = [];

    foreach (indonesianTranslations() as $key => $translation) {
        preg_match_all('/:[a-z_]+/i', $key, $placeholders);

        foreach ($placeholders[0] as $placeholder) {
            if (! str_contains($translation, $placeholder)) {
                $broken[] = $key;
            }
        }
    }

    expect($broken)->toBe([]);
});
