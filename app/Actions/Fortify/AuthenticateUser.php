<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateUser
{
    /**
     * Find the active user that matches the submitted username and password.
     */
    public function __invoke(Request $request): ?User
    {
        $credentials = $request->only(['username', 'password']);

        if (! Auth::validate([...$credentials, 'is_active' => true])) {
            return null;
        }

        $user = Auth::getLastAttempted();

        return $user instanceof User ? $user : null;
    }
}
