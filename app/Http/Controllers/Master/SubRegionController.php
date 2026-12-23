<?php

namespace App\Http\Controllers\Master;

use App\Concerns\DeletesUnusedRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SubRegionRequest;
use App\Models\SubRegion;
use App\Support\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SubRegionController extends Controller
{
    use DeletesUnusedRecords;

    /**
     * Show the list of sub-regions.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SubRegion::class);

        $table = TableQuery::for(SubRegion::query()->select(['id', 'code', 'name', 'is_active']), $request)
            ->searchable('code', 'name')
            ->sortable(['code', 'name', 'is_active'], default: 'code')
            ->filterable(['is_active' => ['0', '1']]);

        return Inertia::render('master/sub-regions/index', [
            'subRegions' => $table->paginate(),
            'table' => $table->state(),
        ]);
    }

    /**
     * Create a sub-region.
     */
    public function store(SubRegionRequest $request): RedirectResponse
    {
        SubRegion::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sub-region created.')]);

        return back();
    }

    /**
     * Update a sub-region.
     */
    public function update(SubRegionRequest $request, SubRegion $subRegion): RedirectResponse
    {
        $subRegion->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sub-region updated.')]);

        return back();
    }

    /**
     * Delete a sub-region that no branch uses.
     */
    public function destroy(SubRegion $subRegion): RedirectResponse
    {
        Gate::authorize('delete', $subRegion);

        return $this->deleteUnused(
            $subRegion,
            deletedMessage: __('Sub-region deleted.'),
            inUseMessage: __('This sub-region is still used by branches. Deactivate it instead.'),
        );
    }
}
