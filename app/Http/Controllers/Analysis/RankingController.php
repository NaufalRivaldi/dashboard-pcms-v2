<?php

namespace App\Http\Controllers\Analysis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analysis\RankingRequest;
use App\Support\Analysis\BranchRanking;
use Inertia\Inertia;
use Inertia\Response;

class RankingController extends Controller
{
    /**
     * Show the branches with the highest or lowest figures of one month or year.
     */
    public function __invoke(RankingRequest $request): Response
    {
        $errors = $request->filterErrors();
        $period = $request->range();

        return Inertia::render('analysis/rankings', [
            'order' => $request->order(),
            'period' => ['unit' => $period->unit, 'value' => $period->periodOf($period->from)],
            'filterErrors' => $errors,
            'ranking' => $errors === [] ? BranchRanking::for($request->user(), $period, $request->isTop()) : null,
            'limits' => $request->limits(),
        ]);
    }
}
