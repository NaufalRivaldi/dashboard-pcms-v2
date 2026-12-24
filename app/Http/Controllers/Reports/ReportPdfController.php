<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\MonthlyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ReportPdfController extends Controller
{
    /**
     * Download one report as a PDF.
     */
    public function __invoke(MonthlyReport $report): Response
    {
        Gate::authorize('exportPdf', $report);

        $report->load([
            'branch',
            'submitter',
            'approver',
            'subjectCounts.subject',
            'educationCounts.educationLevel',
        ]);

        return Pdf::loadView('pdf.report', [
            'report' => $report,
            'timezone' => config()->string('reports.timezone'),
            'royaltyRate' => (float) config()->string('reports.royalty_rate') * 100,
        ])->setOption('isFontSubsettingEnabled', true)->download("{$report->branch->code}-{$report->period->format('Ym')}.pdf");
    }
}
