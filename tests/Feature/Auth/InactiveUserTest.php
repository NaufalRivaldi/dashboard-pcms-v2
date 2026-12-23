<?php

use App\Models\User;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

test('inactive users cannot sign in with a password', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('inactive users cannot sign in with a passkey', function () {
    $passkey = new Passkey;
    $passkey->setRelation('user', User::factory()->inactive()->create());

    expect(Passkeys::allowsLogin(request(), $passkey))->toBeFalse();
});

test('active users can sign in with a passkey', function () {
    $passkey = new Passkey;
    $passkey->setRelation('user', User::factory()->create());

    expect(Passkeys::allowsLogin(request(), $passkey))->toBeTrue();
});

test('deactivating a user ends their open session', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->forceFill(['is_active' => false])->save();

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->assertGuest();
});

test('a form sent by a deactivated user is redirected with a get request', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Changed', 'email' => $user->email])
        ->assertRedirect(route('login'))
        ->assertStatus(303);

    expect($user->refresh()->name)->not->toBe('Changed');
});
