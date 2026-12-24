<?php

namespace App\Http\Controllers;

use App\Enums\PeriodUnit;
use App\Models\Branch;
use App\Support\Analysis\AnalysisRange;
use App\Support\Analysis\ReportFigures;
use App\Support\Dashboard\MonthlyChange;
use App\Support\Dashboard\ToDo;
use App\Support\Reports\ReportMonths;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show what the user has to do, the figures of the last finished month and where the branches are.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $month = ReportMonths::latest()->subMonth();
        $branches = Branch::query()
            ->where('is_active', true)
            ->visibleTo($user)
            ->with('region:id,name')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'region_id', 'latitude', 'longitude']);

        return Inertia::render('dashboard', [
            'period' => $month->format('Y-m'),
            'toDo' => new ToDo($user, $month)->toArray(),
            'trend' => ReportFigures::trend($user, new AnalysisRange(PeriodUnit::Month, $month->subMonths(11), $month)),
            'change' => MonthlyChange::for($user, $month),
            'branches' => $branches->map(fn (Branch $branch): array => [
                ...$branch->only(['id', 'code', 'name']),
                'region' => $branch->region?->name,
                'latitude' => $branch->latitude === null ? null : (float) $branch->latitude,
                'longitude' => $branch->longitude === null ? null : (float) $branch->longitude,
            ]),
        ]);
    }
}
