<?php

use App\Models\Branch;
use App\Models\Region;
use App\Models\Subject;
use App\Models\SubRegion;
use App\Models\User;

dataset('records with a status', [
    'branch' => ['branches', fn () => Branch::factory()->create()],
    'region' => ['regions', fn () => Region::factory()->create()],
    'sub-region' => ['sub-regions', fn () => SubRegion::factory()->create()],
    'subject' => ['subjects', fn () => Subject::factory()->create()],
    'user' => ['users', fn () => User::factory()->approver()->create()],
]);

test('admins can change the status from the list', function (string $resource, Closure $create) {
    $record = $create();
    $list = route("{$resource}.index", ['page' => 2]);
    $this->actingAs(User::factory()->admin()->create())->from($list);

    $this->put(route("{$resource}.status", $record), ['is_active' => false])
        ->assertRedirect($list)
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => "{$record->name} sekarang nonaktif."]);
    expect($record->refresh()->is_active)->toBeFalse();

    $this->put(route("{$resource}.status", $record), ['is_active' => true])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => "{$record->name} sekarang aktif."]);
    expect($record->refresh()->is_active)->toBeTrue();
})->with('records with a status');

test('only admins can change a status', function (string $resource, Closure $create) {
    $record = $create();

    $this->put(route("{$resource}.status", $record), ['is_active' => false])->assertRedirect(route('login'));

    foreach (['owner', 'approver', 'branchUser'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create())
            ->put(route("{$resource}.status", $record), ['is_active' => false])
            ->assertForbidden();
    }

    expect($record->refresh()->is_active)->toBeTrue();
})->with('records with a status');

test('changing a status changes nothing else', function () {
    $user = User::factory()->approver()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('users.status', $user), ['is_active' => false, 'role' => 'admin', 'name' => 'Lain'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->only(['name', 'role', 'password']))->toBe($user->only(['name', 'role', 'password']));
});

test('a status is yes or no', function (mixed $status) {
    $region = Region::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('regions.status', $region), ['is_active' => $status])
        ->assertSessionHasErrors('is_active');

    expect($region->refresh()->is_active)->toBeTrue();
})->with([null, 'x']);

test('admins cannot deactivate themselves from the list', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('users.status', $admin), ['is_active' => false])
        ->assertSessionHasErrors('is_active');

    expect($admin->refresh()->is_active)->toBeTrue();
});
