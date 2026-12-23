<?php

use App\Models\User;
use App\Support\TemporaryPassword;
use Illuminate\Support\Facades\Auth;
use Inertia\Support\SessionKey;

/**
 * Reset the access of a user as an admin and return the temporary password shown to that admin.
 */
function resetAccess(User $user): string
{
    test()->actingAs(User::factory()->admin()->create())
        ->put(route('users.reset-access', $user))
        ->assertRedirect()
        ->assertInertiaFlash('temporaryPassword.username', $user->username);

    $password = session(SessionKey::FLASH_DATA)['temporaryPassword']['password'];
    Auth::logout();

    return $password;
}

test('the temporary password signs in and must be changed', function () {
    $user = User::factory()->approver()->create();
    $password = resetAccess($user);

    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password']);
    $this->assertGuest();

    $this->post(route('login.store'), ['username' => $user->username, 'password' => $password]);
    $this->assertAuthenticatedAs($user);
    $this->get(route('dashboard'))->assertRedirect(route('password.change'));
});

test('a reset removes every other way to sign in', function () {
    $user = User::factory()->approver()->withTwoFactor()->create();
    $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'abc', 'credential' => []]);
    $rememberToken = $user->remember_token;

    resetAccess($user);

    expect($user->refresh())
        ->two_factor_secret->toBeNull()
        ->two_factor_recovery_codes->toBeNull()
        ->two_factor_confirmed_at->toBeNull()
        ->remember_token->not->toBe($rememberToken)
        ->remember_token->not->toBeEmpty()
        ->and($user->passkeys()->count())->toBe(0);
});

test('an open session can only change the password', function () {
    $user = User::factory()->approver()->create();
    resetAccess($user);

    $this->actingAs($user->refresh())->get(route('profile.edit'))->assertRedirect(route('password.change'));
});

test('admins cannot reset their own access', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('users.reset-access', $admin))->assertForbidden();

    expect($admin->refresh()->must_change_password)->toBeFalse();
});

test('every reset gives another password', function () {
    $user = User::factory()->approver()->create();

    expect(resetAccess($user))->not->toBe(resetAccess($user));
});

test('temporary passwords have no look-alikes', function () {
    foreach (range(1, 200) as $_) {
        expect(TemporaryPassword::generate())->toMatch('/^[A-Za-z0-9]{12}$/')->not->toMatch('/[0O1lI]/');
    }
});
