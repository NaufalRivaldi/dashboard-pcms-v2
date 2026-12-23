<?php

namespace App\Support\Reports;

/**
 * Splits an exported text file into lines and columns.
 */
final class ReportFileReader
{
    private const string BYTE_ORDER_MARK = "\xEF\xBB\xBF";

    private const string COLUMN = '(?:\s*"(?:[^"]++|"")*+"\s*|(?!\s*")[^;]*+)';

    private const string WELL_QUOTED_LINE = '/^'.self::COLUMN.'(?:;'.self::COLUMN.')*+\z/';

    /**
     * @return array<int, list<string>|null> Columns per line number, without blank lines. Null when the quotes of a line are wrong.
     */
    public static function read(string $contents): array
    {
        $lines = [];

        foreach (preg_split('/\r\n|\r|\n/', self::toStorableText($contents)) ?: [] as $index => $line) {
            if (trim($line) !== '') {
                $lines[$index + 1] = self::columns($line);
            }
        }

        return $lines;
    }

    /**
     * A missing quote would join two columns and move the rest, so that an amount is read from the wrong column.
     *
     * @return list<string>|null
     */
    private static function columns(string $line): ?array
    {
        if (preg_match(self::WELL_QUOTED_LINE, $line) !== 1) {
            return null;
        }

        return array_map(
            fn (?string $column): string => trim((string) $column),
            str_getcsv($line, ';', '"', ''),
        );
    }

    /**
     * Older Windows programs do not export UTF-8, and Postgres refuses text that is not UTF-8 or holds null characters.
     */
    private static function toStorableText(string $contents): string
    {
        if (str_starts_with($contents, self::BYTE_ORDER_MARK)) {
            $contents = substr($contents, strlen(self::BYTE_ORDER_MARK));
        }

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        return str_replace("\0", '', $contents);
    }
}
