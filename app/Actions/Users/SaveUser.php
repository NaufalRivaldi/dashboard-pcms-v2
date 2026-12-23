<?php

namespace App\Actions\Users;

use App\Enums\Locale;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\TemporaryPassword;

class SaveUser
{
    /**
     * Save a user and return the temporary password of a new one. Only branch users keep a branch.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $user, array $attributes): ?string
    {
        $user->forceFill($attributes);

        if ($user->role !== UserRole::BranchUser) {
            $user->branch_id = null;
        }

        $temporaryPassword = $user->exists ? null : TemporaryPassword::generate();

        if ($temporaryPassword !== null) {
            $user->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'locale' => Locale::Indonesian,
            ]);
        }

        $user->save();

        return $temporaryPassword;
    }
}
