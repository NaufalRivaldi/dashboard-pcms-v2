<?php

namespace App\Support\Reports;

use Carbon\CarbonImmutable;

/**
 * The months for which a report can exist.
 */
final class ReportMonths
{
    public static function first(): CarbonImmutable
    {
        return CarbonImmutable::parse('2020-01-01');
    }

    public static function latest(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(config()->string('reports.timezone'))->format('Y-m-01'));
    }
}
