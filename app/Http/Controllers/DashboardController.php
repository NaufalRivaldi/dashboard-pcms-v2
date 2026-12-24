<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show where the active branches are that the user may see.
     */
    public function __invoke(Request $request): Response
    {
        $branches = Branch::query()
            ->where('is_active', true)
            ->visibleTo($request->user())
            ->with('region:id,name')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'region_id', 'latitude', 'longitude']);

        return Inertia::render('dashboard', [
            'branches' => $branches->map(fn (Branch $branch): array => [
                ...$branch->only(['id', 'code', 'name']),
                'region' => $branch->region?->name,
                'latitude' => $branch->latitude === null ? null : (float) $branch->latitude,
                'longitude' => $branch->longitude === null ? null : (float) $branch->longitude,
            ]),
        ]);
    }
}
