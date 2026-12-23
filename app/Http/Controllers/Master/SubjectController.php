<?php

namespace App\Http\Controllers\Master;

use App\Actions\SaveSubject;
use App\Concerns\DeletesUnusedRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SubjectRequest;
use App\Models\Subject;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SubjectController extends Controller
{
    use DeletesUnusedRecords;

    /**
     * Show the list of subjects.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Subject::class);

        $subjects = Subject::query()
            ->select(['id', 'name', 'is_active'])
            ->with(['aliases' => fn (Relation $aliases) => $aliases->orderBy('name')]);

        $table = TableQuery::for($subjects, $request)
            ->searchable('name')
            ->searchableRelation('aliases', 'name')
            ->sortable(['name', 'is_active'], default: 'name')
            ->filterable(['is_active' => ['0', '1']]);

        return Inertia::render('master/subjects/index', [
            'subjects' => $table->paginate()->through(fn (Subject $subject): array => [
                'id' => $subject->id,
                'name' => $subject->name,
                'is_active' => $subject->is_active,
                'aliases' => $subject->aliases->pluck('name'),
            ]),
            'table' => $table->state(),
        ]);
    }

    /**
     * Create a subject with its other spellings.
     */
    public function store(SubjectRequest $request, SaveSubject $saveSubject): RedirectResponse
    {
        $this->save($saveSubject, new Subject, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subject created.')]);

        return back();
    }

    /**
     * Update a subject and its other spellings.
     */
    public function update(SubjectRequest $request, Subject $subject, SaveSubject $saveSubject): RedirectResponse
    {
        $this->save($saveSubject, $subject, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subject updated.')]);

        return back();
    }

    /**
     * Delete a subject that nothing refers to.
     */
    public function destroy(Subject $subject): RedirectResponse
    {
        Gate::authorize('delete', $subject);

        return $this->deleteUnused(
            $subject,
            deletedMessage: __('Subject deleted.'),
            inUseMessage: __('This subject is still in use. Deactivate it instead.'),
        );
    }

    private function save(SaveSubject $saveSubject, Subject $subject, SubjectRequest $request): void
    {
        /** @var array{name: string, aliases: list<string>} $data */
        $data = $request->validated();

        $saveSubject->handle($subject, $data['name'], $request->boolean('is_active'), $data['aliases']);
    }
}
