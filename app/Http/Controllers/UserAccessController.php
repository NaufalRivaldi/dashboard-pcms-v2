<?php

namespace App\Http\Controllers;

use App\Actions\Users\ResetUserAccess;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class UserAccessController extends Controller
{
    /**
     * Reset the access of a user and show the temporary password once.
     */
    public function __invoke(User $user, ResetUserAccess $resetUserAccess): RedirectResponse
    {
        Gate::authorize('resetAccess', $user);

        Inertia::flash('temporaryPassword', [
            'password' => $resetUserAccess->handle($user),
            'username' => $user->username,
        ]);

        return back();
    }
}
