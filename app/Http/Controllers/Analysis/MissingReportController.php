<?php

namespace App\Http\Controllers\Analysis;

use App\Enums\ReportPartType;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ReportPart;
use App\Support\Reports\MissingReports;
use App\Support\Reports\ReportMonths;
use App\Support\TableQuery;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MissingReportController extends Controller
{
    /**
     * Show the active branches that have not submitted their report of one month.
     */
    public function __invoke(Request $request): Response
    {
        Gate::authorize('view-missing-reports');

        $period = $this->period($request);
        $table = TableQuery::for(MissingReports::in($period)->with('owner:id,name'), $request)
            ->searchable('code', 'name')
            ->searchableRelation('owner', 'name')
            ->sortable(['code', 'name'], default: 'code')
            ->filterable(['state' => [MissingReports::NOT_STARTED, MissingReports::DRAFT]]);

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
