<?php

namespace App\Http\Controllers\Master;

use App\Concerns\DeletesUnusedRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\EducationLevelRequest;
use App\Models\EducationLevel;
use App\Support\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EducationLevelController extends Controller
{
    use DeletesUnusedRecords;

    /**
     * Show the list of education levels.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', EducationLevel::class);

        $table = TableQuery::for(EducationLevel::query()->select(['id', 'name', 'color', 'sort_order']), $request)
            ->searchable('name')
            ->sortable(['sort_order', 'name'], default: 'sort_order');

        return Inertia::render('master/education-levels/index', [
            'educationLevels' => $table->paginate(),
            'table' => $table->state(),
        ]);
    }

    /**
     * Create an education level.
     */
    public function store(EducationLevelRequest $request): RedirectResponse
    {
        EducationLevel::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Education level created.')]);

        return back();
    }

    /**
     * Update an education level.
     */
    public function update(EducationLevelRequest $request, EducationLevel $educationLevel): RedirectResponse
    {
        $educationLevel->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Education level updated.')]);

        return back();
    }

    /**
     * Delete an education level that nothing refers to.
     */
    public function destroy(EducationLevel $educationLevel): RedirectResponse
    {
        Gate::authorize('delete', $educationLevel);

        return $this->deleteUnused(
            $educationLevel,
            deletedMessage: __('Education level deleted.'),
            inUseMessage: __('This education level is still in use and cannot be deleted.'),
        );
    }
}
