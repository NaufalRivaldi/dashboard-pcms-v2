<?php

use App\Enums\Locale;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests see indonesian by default', function () {
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

test('guests can switch language', function () {
    $this->from(route('login'))->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'))
        ->assertCookie('locale', 'en');

    $this->withCookie('locale', 'en')->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('an unknown language cookie falls back to indonesian', function () {
    $this->withCookie('locale', 'xx')->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

test('a signed-in user keeps their language over the cookie', function () {
    $user = User::factory()->create(['locale' => Locale::Indonesian]);

    $this->actingAs($user)->put(route('locale.update'), ['locale' => 'en']);

    expect($user->refresh()->locale)->toBe(Locale::English);
    $this->withCookie('locale', 'id')->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('unsupported languages are rejected', function () {
    $this->put(route('locale.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
});

test('switching language returns to the same list view', function () {
    $url = route('dashboard', ['search' => 'jakarta', 'page' => 2]);

    $this->actingAs(User::factory()->create())->from($url)
        ->put(route('locale.update'), ['locale' => 'en'])->assertRedirect($url);
});

test('users who must change their password can switch language', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->put(route('locale.update'), ['locale' => 'en']);

    expect($user->refresh()->locale)->toBe(Locale::English);
});

test('validation messages follow the language', function () {
    $this->post(route('login.store'), [])->assertSessionHasErrors([
        'username' => 'Username wajib diisi.',
    ]);
});

test('emails use the language of the recipient', function () {
    expect(User::factory()->create(['locale' => Locale::English])->preferredLocale())->toBe('en');
});

test('shows the no access page in indonesian', function () {
    $this->actingAs(User::factory()->create(['locale' => Locale::Indonesian]))
        ->get(route('regions.index'))
        ->assertForbidden()
        ->assertSee('Anda tidak memiliki akses ke halaman ini.')
        ->assertDontSee('This action is unauthorized.');
});
