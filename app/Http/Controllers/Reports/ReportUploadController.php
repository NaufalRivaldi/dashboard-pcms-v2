<?php

namespace App\Http\Controllers\Reports;

use App\Actions\Reports\ImportReportFile;
use App\Enums\ReportPartType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\UploadReportFileRequest;
use App\Models\MonthlyReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;

class ReportUploadController extends Controller
{
    private const int SHOWN_ERRORS = 100;

    /**
     * Fill one part of a report from an exported file.
     */
    public function __invoke(
        UploadReportFileRequest $request,
        MonthlyReport $report,
        ReportPartType $part,
        ImportReportFile $importReportFile,
    ): RedirectResponse {
        /** @var UploadedFile $file */
        $file = $request->file('file');

        $errors = $importReportFile->handle($report, $part, $file, $request->user());

        if ($errors !== []) {
            Inertia::flash('fileErrors', [
                'part' => $part->value,
                'filename' => mb_scrub($file->getClientOriginalName()),
                'errors' => array_slice($errors, 0, self::SHOWN_ERRORS),
                'total' => count($errors),
            ]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File uploaded.')]);

        return back();
    }
}
