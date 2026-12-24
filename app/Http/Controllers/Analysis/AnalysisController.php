<?php

namespace App\Http\Controllers\Analysis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analysis\AnalysisRequest;
use App\Support\Analysis\ReportFigures;
use Inertia\Inertia;
use Inertia\Response;

class AnalysisController extends Controller
{
    /**
     * Show how the approved numbers develop over time.
     */
    public function __invoke(AnalysisRequest $request): Response
    {
        $errors = $request->filterErrors();
        $range = $request->range();
        $selection = $errors === [] ? $request->selection() : null;

        return Inertia::render('analysis/index', [
            'range' => $range->state(),
            'group' => $request->group(),
            'selection' => $selection,
            'filterErrors' => $errors,
            'figures' => $errors === []
                ? ReportFigures::for($request->user(), $range, $selection['group'] ?? null, $selection['id'] ?? null)
                : null,
            'options' => $request->options()->all(),
            'limits' => $request->limits(),
        ]);
    }
}
