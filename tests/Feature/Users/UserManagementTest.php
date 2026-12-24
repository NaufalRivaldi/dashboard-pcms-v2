<?php

use App\Enums\Locale;
use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function userData(array $changes = []): array
{
    return [
        'name' => 'Budi Santoso',
        'username' => 'budi',
        'email' => 'budi@example.com',
        'role' => UserRole::Approver->value,
        'branch_id' => null,
        'is_active' => true,
        ...$changes,
    ];
}

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function currentUserData(User $user, array $changes = []): array
{
    return userData([
        'name' => $user->name,
        'username' => $user->username,
        'email' => $user->email,
        'role' => $user->role->value,
        'branch_id' => $user->branch_id,
        'is_active' => $user->is_active,
        ...$changes,
    ]);
}

test('only admins can manage users', function (string $state) {
    $other = User::factory()->owner()->create();
    $this->actingAs(User::factory()->{$state}()->create());

    $this->get(route('users.index'))->assertForbidden();
    $this->post(route('users.store'), userData())->assertForbidden();
    $this->put(route('users.update', $other), userData())->assertForbidden();
    $this->put(route('users.reset-access', $other))->assertForbidden();
})->with(['owner', 'approver', 'branchUser']);

describe('as an admin', function () {
    beforeEach(function () {
        $this->admin = User::factory()->admin()->create(['name' => 'Zz Admin']);
        $this->actingAs($this->admin);
    });

    test('the list exposes no secrets', function () {
        $branch = Branch::factory()->create();
        $user = User::factory()->branchUser($branch)->withTwoFactor()->create(['name' => 'Aa Branch']);

        $this->get(route('users.index'))->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->where('users.data.0', [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => 'branch_user',
                'is_active' => true,
                'branch_id' => $branch->id,
                'branch' => ['id' => $branch->id, 'name' => $branch->name],
                'owned_branches_count' => 0,
            ])
            ->where('options.branches', [['id' => $branch->id, 'name' => "{$branch->code} - {$branch->name}", 'is_active' => true]]));
    });

    test('admins can create a user', function () {
        $this->post(route('users.store'), userData(['username' => ' Budi ']))
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('temporaryPassword.username', 'budi');

        $user = User::query()->where('username', 'budi')->sole();
        $password = session(SessionKey::FLASH_DATA)['temporaryPassword']['password'];

        expect($user)
            ->must_change_password->toBeTrue()
            ->role->toBe(UserRole::Approver)
            ->locale->toBe(Locale::Indonesian)
            ->and(Hash::check($password, $user->password))->toBeTrue();
    });

    test('usernames and emails are unique in any case', function () {
        User::factory()->create(['username' => 'budi', 'email' => 'budi@example.com']);

        $this->post(route('users.store'), userData(['username' => 'Budi', 'email' => 'Budi@Example.com']))
            ->assertSessionHasErrors(['username', 'email']);
    });

    test('usernames have a fixed format', function (string $username, bool $isValid) {
        $response = $this->post(route('users.store'), userData(['username' => $username]));

        $isValid
            ? $response->assertSessionHasNoErrors()
            : $response->assertSessionHasErrors('username');
    })->with([
        ['ab', false],
        ['a b c', false],
        [str_repeat('a', 51), false],
        ['budi.s-1_x', true],
    ]);

    test('an old username may stay until it is changed', function () {
        $user = User::factory()->approver()->create(['username' => 'a b']);

        $this->put(route('users.update', $user), currentUserData($user, ['name' => 'Nama Baru']))
            ->assertSessionHasNoErrors();
        $this->put(route('users.update', $user), currentUserData($user, ['username' => 'c d']))
            ->assertSessionHasErrors('username');

        expect($user->refresh())->name->toBe('Nama Baru')->username->toBe('a b');
    });

    test('malformed values are refused', function () {
        $this->post(route('users.store'), userData([
            'name' => ['x'], 'username' => ['x'], 'email' => ['x'], 'role' => ['x'], 'is_active' => 'x',
        ]))->assertSessionHasErrors(['name', 'username', 'email', 'role', 'is_active']);
        $this->post(route('users.store'), userData(['role' => 'superuser']))->assertSessionHasErrors('role');
    });

    test('a branch user needs a branch', function () {
        $this->post(route('users.store'), userData(['role' => 'branch_user']))->assertSessionHasErrors('branch_id');
        $this->post(route('users.store'), userData(['role' => 'branch_user', 'branch_id' => 999]))
            ->assertSessionHasErrors('branch_id');
    });

    test('other roles have no branch', function () {
        $branch = Branch::factory()->create();
        $branchUser = User::factory()->branchUser($branch)->create();

        $this->post(route('users.store'), userData(['role' => 'owner', 'branch_id' => $branch->id]))
            ->assertSessionHasNoErrors();
        $this->put(route('users.update', $branchUser), currentUserData($branchUser, ['role' => 'approver']))
            ->assertSessionHasNoErrors();

        expect(User::query()->where('username', 'budi')->sole()->branch_id)->toBeNull()
            ->and($branchUser->refresh()->branch_id)->toBeNull();
    });

    test('an inactive branch is refused unless unchanged', function () {
        $branch = Branch::factory()->inactive()->create();
        $user = User::factory()->branchUser($branch)->create();

        $this->post(route('users.store'), userData(['role' => 'branch_user', 'branch_id' => $branch->id]))
            ->assertSessionHasErrors('branch_id');
        $this->put(route('users.update', $user), currentUserData($user, ['name' => 'Nama Baru']))
            ->assertSessionHasNoErrors();

        expect($user->refresh())->name->toBe('Nama Baru')->branch_id->toBe($branch->id);
    });

    test('an owner with branches keeps the role', function () {
        $owner = User::factory()->owner()->create();
        Branch::factory()->count(2)->for($owner, 'owner')->create();

        $this->put(route('users.update', $owner), currentUserData($owner, ['role' => 'approver']))
            ->assertSessionHasErrors('role');

        expect(session('errors')->first('role'))->toContain('2')
            ->and($owner->refresh()->role)->toBe(UserRole::Owner);
    });

    test('an owner without branches can change role', function () {
        $owner = User::factory()->owner()->create();

        $this->put(route('users.update', $owner), currentUserData($owner, ['role' => 'approver']))
            ->assertSessionHasNoErrors();

        expect($owner->refresh()->role)->toBe(UserRole::Approver);
    });

    test('admins cannot change their own role or status', function () {
        $this->put(route('users.update', $this->admin), currentUserData($this->admin, ['role' => 'owner', 'is_active' => false]))
            ->assertSessionHasErrors(['role', 'is_active']);
        $this->put(route('users.update', $this->admin), currentUserData($this->admin, ['name' => 'Admin Baru', 'email' => 'baru@example.com']))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Pengguna diperbarui.'])
            ->assertInertiaFlashMissing('temporaryPassword');

        expect($this->admin->refresh())
            ->name->toBe('Admin Baru')
            ->email->toBe('baru@example.com')
            ->role->toBe(UserRole::Admin)
            ->is_active->toBeTrue();
    });

    test('users can be deactivated and activated', function () {
        $user = User::factory()->approver()->create();

        $this->put(route('users.update', $user), currentUserData($user, ['is_active' => false]))->assertSessionHasNoErrors();
        expect($user->refresh()->is_active)->toBeFalse();
        $this->put(route('users.update', $user), currentUserData($user, ['is_active' => true]))->assertSessionHasNoErrors();
        expect($user->refresh()->is_active)->toBeTrue();

        $this->put(route('users.update', $user), currentUserData($user, ['is_active' => false]));
        $this->actingAs($user->refresh())->get(route('dashboard'))->assertRedirect(route('login'));
    });

    test('saving a user keeps the password', function () {
        $user = User::factory()->approver()->create();

        $this->put(route('users.update', $user), currentUserData($user, ['password' => 'hacked-password', 'must_change_password' => true]));

        expect($user->refresh())
            ->must_change_password->toBeFalse()
            ->and(Hash::check('password', $user->password))->toBeTrue();
    });

    test('users cannot be deleted', function () {
        $this->delete('/users/'.User::factory()->create()->id)->assertMethodNotAllowed();
    });

    test('users can be filtered by role and status', function () {
        $inactiveOwner = User::factory()->owner()->inactive()->create();
        User::factory()->owner()->create();
        User::factory()->approver()->inactive()->create();

        $this->get(route('users.index', ['filter' => ['role' => 'owner', 'is_active' => '0']]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $inactiveOwner->id));
    });
});
