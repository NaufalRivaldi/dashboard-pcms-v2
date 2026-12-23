<?php

use App\Models\Branch;
use App\Models\Region;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are sent to login', function () {
    $this->get(route('regions.index'))->assertRedirect(route('login'));
});

test('only admins can manage regions', function (string $state) {
    $region = Region::factory()->create();
    $this->actingAs(User::factory()->{$state}()->create());

    $this->get(route('regions.index'))->assertForbidden();
    $this->post(route('regions.store'), ['code' => '99', 'name' => 'Bali', 'is_active' => true])->assertForbidden();
    $this->put(route('regions.update', $region), ['code' => '99', 'name' => 'Bali', 'is_active' => true])->assertForbidden();
    $this->delete(route('regions.destroy', $region))->assertForbidden();
})->with(['owner', 'approver', 'branchUser']);

test('abilities are shared with the page', function (string $state, bool $canManageMasterData) {
    $this->actingAs(User::factory()->{$state}()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can.manageMasterData', $canManageMasterData));
})->with([['admin', true], ['owner', false]]);

describe('as an admin', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('admins can create a region', function () {
        $this->from(route('regions.index', ['search' => 'jak']))
            ->post(route('regions.store'), ['code' => ' jk1 ', 'name' => 'Jakarta', 'is_active' => true])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('regions.index', ['search' => 'jak']))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Wilayah dibuat.']);

        $region = Region::query()->sole();

        expect($region->code)->toBe('JK1')
            ->and($region->name)->toBe('Jakarta')
            ->and($region->is_active)->toBeTrue();
    });

    test('region codes are unique', function () {
        Region::factory()->create(['code' => 'JK1']);

        $this->post(route('regions.store'), ['code' => 'jk1', 'name' => 'Jakarta', 'is_active' => true])
            ->assertSessionHasErrors('code');

        expect(Region::query()->count())->toBe(1);
    });

    test('a region needs a code, a name and a status', function () {
        $this->post(route('regions.store'), [])->assertSessionHasErrors(['code', 'name', 'is_active']);
    });

    test('malformed region codes are rejected', function () {
        $this->post(route('regions.store'), ['code' => ['x'], 'name' => 'Jakarta', 'is_active' => true])
            ->assertSessionHasErrors('code');
    });

    test('a region can keep its own code when updated', function () {
        $region = Region::factory()->create(['code' => 'JK1']);

        $this->put(route('regions.update', $region), ['code' => 'JK1', 'name' => 'Jakarta Raya', 'is_active' => true])
            ->assertSessionHasNoErrors();

        expect($region->refresh()->name)->toBe('Jakarta Raya');
    });

    test('admins can deactivate a region', function () {
        $region = Region::factory()->create();

        $this->put(route('regions.update', $region), ['code' => $region->code, 'name' => $region->name, 'is_active' => false])
            ->assertSessionHasNoErrors();

        expect($region->refresh()->is_active)->toBeFalse();
    });

    test('unused regions can be deleted', function () {
        $region = Region::factory()->create();

        $this->delete(route('regions.destroy', $region))
            ->assertInertiaFlash('toast.type', 'success');

        expect($region->fresh())->toBeNull();
    });

    test('regions in use cannot be deleted', function () {
        $region = Region::factory()->create();
        Branch::factory()->for($region)->create();

        $this->delete(route('regions.destroy', $region))
            ->assertRedirect()
            ->assertInertiaFlash('toast.type', 'error');

        expect($region->fresh())->not->toBeNull();
    });
});

test('an id that cannot exist is not found', function (string $id) {
    $this->actingAs(User::factory()->admin()->create())
        ->delete("/master/regions/{$id}")
        ->assertNotFound();
})->with(['abc', '99999999999999999999']);
