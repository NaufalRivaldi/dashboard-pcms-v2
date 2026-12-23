<?php

namespace App\Http\Controllers\Master;

use App\Concerns\DeletesUnusedRecords;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\BranchRequest;
use App\Models\Branch;
use App\Models\Region;
use App\Models\SubRegion;
use App\Models\User;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    use DeletesUnusedRecords;

    /**
     * Show the list of branches.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Branch::class);

        $regions = $this->options(Region::query());

        $branches = Branch::query()
            ->select(['id', 'code', 'name', 'region_id', 'sub_region_id', 'owner_id', 'latitude', 'longitude', 'is_active'])
            ->with(['region:id,name', 'subRegion:id,name', 'owner:id,name']);

        $table = TableQuery::for($branches, $request)
            ->searchable('code', 'name')
            ->sortable(['code', 'name', 'is_active'], default: 'code')
            ->filterable([
                'region_id' => array_values(array_map(strval(...), $regions->modelKeys())),
                'is_active' => ['0', '1'],
            ]);

        return Inertia::render('master/branches/index', [
            'branches' => $table->paginate(),
            'table' => $table->state(),
            'options' => [
                'regions' => $regions,
                'subRegions' => $this->options(SubRegion::query()),
                'owners' => $this->options(User::query()->where('role', UserRole::Owner)),
            ],
        ]);
    }

    /**
     * Create a branch.
     */
    public function store(BranchRequest $request): RedirectResponse
    {
        Branch::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Branch created.')]);

        return back();
    }

    /**
     * Update a branch.
     */
    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        $branch->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Branch updated.')]);

        return back();
    }

    /**
     * Delete a branch that nothing refers to.
     */
    public function destroy(Branch $branch): RedirectResponse
    {
        Gate::authorize('delete', $branch);

        return $this->deleteUnused(
            $branch,
            deletedMessage: __('Branch deleted.'),
            inUseMessage: __('This branch is still in use. Deactivate it instead.'),
        );
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Collection<int, TModel>
     */
    private function options(Builder $query): Collection
    {
        return $query->select(['id', 'name', 'is_active'])->orderBy('name')->get();
    }
}
