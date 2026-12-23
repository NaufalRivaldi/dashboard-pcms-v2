<?php

use App\Models\Branch;
use App\Models\Region;
use App\Models\SubRegion;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('only admins can manage sub-regions', function (string $state) {
    $subRegion = SubRegion::factory()->create();
    $data = ['code' => '0101', 'name' => 'Bogor', 'is_active' => true];
    $this->actingAs(User::factory()->{$state}()->create());

    $this->get(route('sub-regions.index'))->assertForbidden();
    $this->post(route('sub-regions.store'), $data)->assertForbidden();
    $this->put(route('sub-regions.update', $subRegion), $data)->assertForbidden();
    $this->delete(route('sub-regions.destroy', $subRegion))->assertForbidden();
})->with(['owner', 'approver', 'branchUser']);

describe('as an admin', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('admins see the sub-regions', function () {
        $subRegion = SubRegion::factory()->create();

        $this->get(route('sub-regions.index'))->assertInertia(fn (Assert $page) => $page
            ->component('master/sub-regions/index')
            ->where('subRegions.data', [[
                'id' => $subRegion->id,
                'code' => $subRegion->code,
                'name' => $subRegion->name,
                'is_active' => true,
            ]])
            ->where('table.sort', 'code'));
    });

    test('admins can create a sub-region', function () {
        $this->post(route('sub-regions.store'), ['code' => ' 0101a ', 'name' => 'Bogor', 'is_active' => true])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Sub-wilayah dibuat.']);

        expect(SubRegion::query()->sole()->code)->toBe('0101A');
    });

    test('sub-region codes are unique', function () {
        $subRegion = SubRegion::factory()->create(['code' => '0101A']);

        $this->post(route('sub-regions.store'), ['code' => '0101a', 'name' => 'Bogor', 'is_active' => true])
            ->assertSessionHasErrors('code');
        $this->put(route('sub-regions.update', $subRegion), ['code' => '0101a', 'name' => 'Bogor', 'is_active' => false])
            ->assertSessionHasNoErrors();

        expect($subRegion->refresh())->name->toBe('Bogor')->is_active->toBeFalse();
    });

    test('the same code may exist as region and sub-region', function () {
        Region::factory()->create(['code' => '08']);

        $this->post(route('sub-regions.store'), ['code' => '08', 'name' => 'Bali', 'is_active' => true])
            ->assertSessionHasNoErrors();
    });

    test('unused sub-regions can be deleted', function () {
        $subRegion = SubRegion::factory()->create();

        $this->delete(route('sub-regions.destroy', $subRegion))->assertInertiaFlash('toast.type', 'success');

        expect($subRegion->fresh())->toBeNull();
    });

    test('sub-regions in use cannot be deleted', function () {
        $subRegion = SubRegion::factory()->create();
        Branch::factory()->for($subRegion)->create();

        $this->delete(route('sub-regions.destroy', $subRegion))
            ->assertRedirect()
            ->assertInertiaFlash('toast.type', 'error');

        expect($subRegion->fresh())->not->toBeNull();
    });
});
