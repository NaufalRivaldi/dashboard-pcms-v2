<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

trait DeletesUnusedRecords
{
    private const string INTEGRITY_VIOLATION = '23000';

    /**
     * Delete a record, unless the foreign keys show that something still refers to it.
     */
    protected function deleteUnused(Model $record, string $deletedMessage, string $inUseMessage): RedirectResponse
    {
        try {
            $record->deleteOrFail();
        } catch (QueryException $exception) {
            if ($exception->getCode() !== self::INTEGRITY_VIOLATION) {
                throw $exception;
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => $inUseMessage]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $deletedMessage]);

        return back();
    }
}
