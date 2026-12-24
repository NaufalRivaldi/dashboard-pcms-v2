<?php

namespace App\Support\Analysis;

use App\Enums\PeriodUnit;
use App\Models\MonthlyReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Active students are the state at one moment. Adding up twelve months would count everyone twelve times,
 * so in a year each branch counts with its latest report only.
 */
final class LatestReports
{
    /**
     * @param  Builder<MonthlyReport>  $reports  Reports within the range.
     * @return Builder<MonthlyReport>
     */
    public static function of(Builder $reports, AnalysisRange $range): Builder
    {
        if ($range->unit === PeriodUnit::Month) {
            return $reports->clone();
        }

        $latest = [];

        foreach ($reports->clone()->toBase()->orderBy('period')->get(['id', 'branch_id', 'period']) as $report) {
            $latest[$report->branch_id.'|'.$range->periodOf(CarbonImmutable::parse($report->period))] = $report->id;
        }

        return MonthlyReport::query()->whereKey(array_values($latest));
    }
}
