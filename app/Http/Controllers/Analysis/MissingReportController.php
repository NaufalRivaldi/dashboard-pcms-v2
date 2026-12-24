<?php

namespace App\Http\Controllers\Analysis;

use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ReportPart;
use App\Support\Reports\ReportMonths;
use App\Support\TableQuery;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MissingReportController extends Controller
{
    private const string NOT_STARTED = 'not_started';

    private const string DRAFT = 'draft';

    /**
     * Show the active branches that have not submitted their report of one month.
     */
    public function __invoke(Request $request): Response
    {
        Gate::authorize('view-missing-reports');

        $period = $this->period($request);
        $table = TableQuery::for($this->branchesWithoutReport($period), $request)
            ->searchable('code', 'name')
            ->searchableRelation('owner', 'name')
            ->sortable(['code', 'name'], default: 'code')
            ->filterable(['state' => [self::NOT_STARTED, self::DRAFT]]);

        $branches = $table->paginate();
        $parts = ReportPart::query()
            ->whereIn('monthly_report_id', $branches->getCollection()->pluck('report_id')->filter())
            ->get(['monthly_report_id', 'type'])
            ->groupBy('monthly_report_id');

        return Inertia::render('analysis/missing-reports', [
            'period' => $period->format('Y-m'),
            'limits' => [
                'first' => ReportMonths::first()->format('Y-m'),
                'latest' => ReportMonths::latest()->format('Y-m'),
            ],
            'branches' => $branches->through(fn (Branch $branch): array => [
                ...$branch->only(['id', 'code', 'name']),
                'owner' => $branch->owner?->name,
                'state' => $branch->getAttribute('state'),
                'report_id' => $branch->getAttribute('report_id'),
                'missing_parts' => array_values(array_filter(
                    ReportPartType::cases(),
                    fn (ReportPartType $type): bool => ! $parts->get($branch->getAttribute('report_id'))?->contains('type', $type),
                )),
            ]),
            'table' => $table->state(),
        ]);
    }

    /**
     * Named like the table itself, so that the calculated state can be filtered like a column.
     *
     * @return Builder<Branch>
     */
    private function branchesWithoutReport(CarbonImmutable $period): Builder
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

        return Branch::query()->fromSub($branches, 'branches')->with('owner:id,name');
    }

    private function period(Request $request): CarbonImmutable
    {
        $requested = $request->query('period');
        $latest = ReportMonths::latest();

        if (! is_string($requested) || ! CarbonImmutable::hasFormat($requested, 'Y-m')) {
            return $latest;
        }

        $period = CarbonImmutable::parse("{$requested}-01");

        return $period->between(ReportMonths::first(), $latest) ? $period : $latest;
    }
}
