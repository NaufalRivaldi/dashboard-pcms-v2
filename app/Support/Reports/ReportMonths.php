<?php

namespace App\Support\Reports;

use Carbon\CarbonImmutable;

/**
 * The months for which a report can exist.
 */
final class ReportMonths
{
    /** Branches start a new month by their own clock, while the application runs on UTC. */
    private const string TIMEZONE = 'Asia/Jakarta';

    public static function first(): CarbonImmutable
    {
        return CarbonImmutable::parse('2020-01-01');
    }

    public static function latest(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(self::TIMEZONE)->format('Y-m-01'));
    }
}
