<?php

namespace App\Http\Controllers\Reports;

use App\Actions\Reports\StoreReportPart;
use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ReportEntryRequest;
use App\Models\MonthlyReport;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ReportEntryController extends Controller
{
    /**
     * Fill one part of a report with numbers typed in by the user.
     */
    public function __invoke(
        ReportEntryRequest $request,
        MonthlyReport $report,
        ReportPartType $part,
        StoreReportPart $storeReportPart,
    ): RedirectResponse {
        $storeReportPart->handle($report, $part, ReportPartSource::Manual, $request->user(), $request->partData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Numbers saved.')]);

        return back();
    }
}
