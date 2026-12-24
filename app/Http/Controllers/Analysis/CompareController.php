<?php

namespace App\Http\Controllers\Analysis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analysis\CompareRequest;
use App\Support\Analysis\ReportFigures;
use Inertia\Inertia;
use Inertia\Response;

class CompareController extends Controller
{
    /**
     * Show the same figures of several branches, regions or sub-regions side by side.
     */
    public function __invoke(CompareRequest $request): Response
    {
        $errors = $request->filterErrors();
        $range = $request->range();
        $group = $request->group();

        return Inertia::render('analysis/compare', [
            'range' => $range->state(),
            'group' => $group,
            'filterErrors' => $errors,
            'series' => array_map(fn (array $choice): array => [
                ...$choice,
                'figures' => ReportFigures::for($request->user(), $range, $group, $choice['id']),
            ], $errors === [] ? $request->choices() : []),
            'options' => $request->options()->all(),
            'limits' => $request->limits(),
        ]);
    }
}
