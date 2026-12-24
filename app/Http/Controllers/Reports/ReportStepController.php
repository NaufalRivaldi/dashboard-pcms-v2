<?php

namespace App\Http\Controllers\Reports;

use App\Actions\Reports\TakeReportStep;
use App\Enums\ReportStep;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ReportStepRequest;
use App\Models\MonthlyReport;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ReportStepController extends Controller
{
    /**
     * Submit, take back, return, approve or reopen a report.
     */
    public function __invoke(
        ReportStepRequest $request,
        MonthlyReport $report,
        ReportStep $step,
        TakeReportStep $takeReportStep,
    ): RedirectResponse {
        $isTaken = $takeReportStep->handle(
            $report,
            $step,
            $request->user(),
            $request->lastEventId(),
            $request->validated('note'),
            $request->confirmedZero(),
        );

        Inertia::flash('toast', $isTaken
            ? ['type' => 'success', 'message' => $step->confirmation()]
            : ['type' => 'error', 'message' => __('This report has changed in the meantime. Check it again before you continue.')]);

        return back();
    }
}
