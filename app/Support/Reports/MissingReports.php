<?php

namespace App\Support\Reports;

use App\Enums\ReportStatus;
use App\Models\Branch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * Active branches that have not submitted their report of a month.
 */
final class MissingReports
{
    public const string NOT_STARTED = 'not_started';

    public const string DRAFT = 'draft';

    /**
     * Each branch has a report_id and a state. The query is named like the table itself, so that the calculated state
     * can be filtered like a column.
     *
     * @return Builder<Branch>
     */
    public static function in(CarbonImmutable $period): Builder
    {
        $branches = Branch::query()
            ->where('branches.is_active', true)
            ->leftJoin('monthly_reports', fn (JoinClause $join) => $join
                ->on('monthly_reports.branch_id', '=', 'branches.id')
                ->where('monthly_reports.period', $period->toDateString()))
            ->where(fn (Builder $query) => $query
                ->whereNull('monthly_reports.id')
                ->orWhere('monthly_reports.status', ReportStatus::Draft))
            ->select(['branches.id', 'branches.code', 'branches.name', 'branches.owner_id', 'monthly_reports.id as report_id'])
            ->selectRaw('case when monthly_reports.id is null then ? else ? end as state', [self::NOT_STARTED, self::DRAFT]);

        return Branch::query()->fromSub($branches, 'branches');
    }
}
