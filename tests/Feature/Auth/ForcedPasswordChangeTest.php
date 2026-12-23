<?php

use App\Models\User;
use Illuminate\Support\Facades\Password;

test('users who must change their password are redirected', function (string $route) {
    $this->actingAs(User::factory()->mustChangePassword()->create())
        ->get(route($route))
        ->assertRedirect(route('password.change'));
})->with(['dashboard', 'profile.edit']);

test('forms sent before changing the password are redirected with a get request', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Changed', 'email' => $user->email])
        ->assertRedirect(route('password.change'))
        ->assertStatus(303);

    expect($user->refresh()->name)->not->toBe('Changed');
});

test('users who must change their password see the change page', function () {
    $this->actingAs(User::factory()->mustChangePassword()->create())
        ->get(route('password.change'))
        ->assertOk();
});

test('users who must change their password can still log out', function () {
    $this->actingAs(User::factory()->mustChangePassword()->create())->post(route('logout'));

    $this->assertGuest();
});

test('changing the password unlocks the application', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->must_change_password)->toBeFalse();
    $this->get(route('dashboard'))->assertOk();
});

test('the new password must differ from the current one', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('password');

    expect($user->refresh()->must_change_password)->toBeTrue();
});

test('resetting the password by email clears the flag', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->must_change_password)->toBeFalse();
});

test('users who need no change skip the page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('password.change'))
        ->assertRedirect(route('dashboard'));
});
