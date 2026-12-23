<?php

namespace App\Support;

/**
 * Branches export the same name as "BIOLA", "# BIOLA" or "GITAR--KLASIK". This reduces them to one form.
 */
final class NameNormalizer
{
    public static function normalize(string $name): string
    {
        $name = ltrim(mb_strtoupper(trim($name)), '# ');
        $words = preg_split('/[\s-]+/', $name, flags: PREG_SPLIT_NO_EMPTY);

        return implode(' ', $words ?: []);
    }
}
