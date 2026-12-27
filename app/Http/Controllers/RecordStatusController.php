<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordStatusRequest;
use App\Models\Branch;
use App\Models\Region;
use App\Models\Subject;
use App\Models\SubRegion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Activates or deactivates one record from its list.
 */
class RecordStatusController extends Controller
{
    public function branch(RecordStatusRequest $request, Branch $branch): RedirectResponse
    {
        return $this->save($request, $branch);
    }

    public function region(RecordStatusRequest $request, Region $region): RedirectResponse
    {
        return $this->save($request, $region);
    }

    public function subRegion(RecordStatusRequest $request, SubRegion $subRegion): RedirectResponse
    {
        return $this->save($request, $subRegion);
    }

    public function subject(RecordStatusRequest $request, Subject $subject): RedirectResponse
    {
        return $this->save($request, $subject);
    }

    public function user(RecordStatusRequest $request, User $user): RedirectResponse
    {
        return $this->save($request, $user);
    }

    private function save(RecordStatusRequest $request, Branch|Region|SubRegion|Subject|User $record): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        $record->forceFill(['is_active' => $isActive])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $isActive
                ? __(':name is now active.', ['name' => $record->name])
                : __(':name is now inactive.', ['name' => $record->name]),
        ]);

        return back();
    }
}
