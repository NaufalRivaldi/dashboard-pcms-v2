<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RegionRequest;
use App\Models\Region;
use App\Support\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RegionController extends Controller
{
    /**
     * Show the list of regions.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Region::class);

        $table = TableQuery::for(Region::query()->select(['id', 'code', 'name', 'is_active']), $request)
            ->searchable('code', 'name')
            ->sortable(['code', 'name', 'is_active'], default: 'code')
            ->filterable(['is_active' => ['0', '1']]);

        return Inertia::render('master/regions/index', [
            'regions' => $table->paginate(),
            'table' => $table->state(),
        ]);
    }

    /**
     * Create a region.
     */
    public function store(RegionRequest $request): RedirectResponse
    {
        Region::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Region created.')]);

        return back();
    }

    /**
     * Update a region.
     */
    public function update(RegionRequest $request, Region $region): RedirectResponse
    {
        $region->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Region updated.')]);

        return back();
    }

    /**
     * Delete a region that no branch uses.
     */
    public function destroy(Region $region): RedirectResponse
    {
        Gate::authorize('delete', $region);

        if ($region->branches()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('This region is still used by branches. Deactivate it instead.'),
            ]);

            return back();
        }

        $region->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Region deleted.')]);

        return back();
    }
}
