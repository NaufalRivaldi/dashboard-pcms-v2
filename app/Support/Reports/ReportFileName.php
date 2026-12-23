<?php

namespace App\Support\Reports;

use Carbon\CarbonImmutable;

/**
 * The branch, report and month that an exported file claims to hold, such as "KMG-LA03-202611.CSV".
 */
final readonly class ReportFileName
{
    private const string PATTERN = '/^([A-Z0-9]+)-([A-Z0-9]+)-(\d{4})(0[1-9]|1[0-2])\.csv$/iD';

    private function __construct(
        public string $branchCode,
        public string $label,
        public CarbonImmutable $period,
    ) {}

    public static function parse(string $name): ?self
    {
        if (preg_match(self::PATTERN, $name, $matches) !== 1) {
            return null;
        }

        [, $branchCode, $label, $year, $month] = $matches;

        return new self(strtoupper($branchCode), strtoupper($label), CarbonImmutable::parse("{$year}-{$month}-01"));
    }
}
