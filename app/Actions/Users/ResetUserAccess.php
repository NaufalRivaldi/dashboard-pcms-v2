<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Support\TemporaryPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

class ResetUserAccess
{
    public function __construct(private readonly DisableTwoFactorAuthentication $disableTwoFactorAuthentication) {}

    /**
     * Replace every way to sign in with one temporary password, and return that password.
     */
    public function handle(User $user): string
    {
        $temporaryPassword = TemporaryPassword::generate();

        DB::transaction(function () use ($user, $temporaryPassword): void {
            $user->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            ($this->disableTwoFactorAuthentication)($user);

            $user->passkeys()->delete();
        });

        return $temporaryPassword;
    }
}
