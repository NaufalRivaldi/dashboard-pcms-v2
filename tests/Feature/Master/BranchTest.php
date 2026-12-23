<?php

use App\Models\Branch;
use App\Models\Region;
use App\Models\SubRegion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function branchData(array $changes = []): array
{
    return [
        'code' => 'KMG',
        'name' => 'Kemang',
        'region_id' => $changes['region_id'] ?? Region::factory()->create()->id,
        'sub_region_id' => $changes['sub_region_id'] ?? SubRegion::factory()->create()->id,
        'owner_id' => $changes['owner_id'] ?? User::factory()->owner()->create()->id,
        'latitude' => null,
        'longitude' => null,
        'is_active' => true,
        ...$changes,
    ];
}

test('only admins can manage branches', function (string $state) {
    $branch = Branch::factory()->create();
    $this->actingAs(User::factory()->{$state}()->create());

    $this->get(route('branches.index'))->assertForbidden();
    $this->post(route('branches.store'), branchData())->assertForbidden();
    $this->put(route('branches.update', $branch), branchData())->assertForbidden();
    $this->delete(route('branches.destroy', $branch))->assertForbidden();
})->with(['owner', 'approver', 'branchUser']);

describe('as an admin', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('admins see branches with region and owner', function () {
        $owner = User::factory()->owner()->create();
        $branch = Branch::factory()->for($owner, 'owner')->create();

        $this->get(route('branches.index'))->assertInertia(fn (Assert $page) => $page
            ->component('master/branches/index')
            ->where('branches.data.0.code', $branch->code)
            ->where('branches.data.0.region', ['id' => $branch->region_id, 'name' => $branch->region->name])
            ->where('branches.data.0.sub_region', ['id' => $branch->sub_region_id, 'name' => $branch->subRegion->name])
            ->where('branches.data.0.owner', ['id' => $owner->id, 'name' => $owner->name])
            ->where('options.owners', [['id' => $owner->id, 'name' => $owner->name, 'is_active' => true]]));
    });

    test('the list needs a fixed number of queries', function () {
        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('branches.index'))->assertOk();

            return count(DB::getQueryLog());
        };

        Branch::factory()->count(2)->for(User::factory()->owner(), 'owner')->create();
        $withTwoBranches = $countQueries();
        Branch::factory()->count(8)->for(User::factory()->owner(), 'owner')->create();

        expect($countQueries())->toBe($withTwoBranches);
    });

    test('admins can create a branch', function () {
        $this->post(route('branches.store'), branchData(['code' => ' kmg ', 'latitude' => '-6,2', 'longitude' => '106,8']))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Cabang dibuat.']);

        expect(Branch::query()->sole())
            ->code->toBe('KMG')
            ->latitude->toBe('-6.2000000')
            ->longitude->toBe('106.8000000');
    });

    test('a branch needs its main fields', function () {
        $this->post(route('branches.store'), [])
            ->assertSessionHasErrors(['code', 'name', 'region_id', 'sub_region_id', 'owner_id', 'is_active']);
    });

    test('branch codes are letters and digits', function (string $code) {
        $this->post(route('branches.store'), branchData(['code' => $code]))->assertSessionHasErrors('code');
    })->with(['KM-G', 'KM G', 'KMÉ']);

    test('branch codes are unique', function () {
        Branch::factory()->create(['code' => 'KMG']);

        $this->post(route('branches.store'), branchData(['code' => 'kmg']))->assertSessionHasErrors('code');
    });

    test('coordinates are optional but come in pairs', function () {
        $this->post(route('branches.store'), branchData(['latitude' => '-6.2']))->assertSessionHasErrors('longitude');
        $this->post(route('branches.store'), branchData(['longitude' => '106.8']))->assertSessionHasErrors('latitude');
        $this->post(route('branches.store'), branchData(['latitude' => '91', 'longitude' => '181']))
            ->assertSessionHasErrors(['latitude', 'longitude']);
        $this->post(route('branches.store'), branchData(['latitude' => '', 'longitude' => '']))->assertSessionHasNoErrors();

        expect(Branch::query()->sole()->latitude)->toBeNull();
    });

    test('only owners can own a branch', function () {
        $approver = User::factory()->approver()->create();

        $this->post(route('branches.store'), branchData(['owner_id' => $approver->id]))
            ->assertSessionHasErrors('owner_id');
    });

    test('inactive choices are refused for a new branch', function () {
        $this->post(route('branches.store'), branchData([
            'region_id' => Region::factory()->inactive()->create()->id,
            'sub_region_id' => SubRegion::factory()->inactive()->create()->id,
            'owner_id' => User::factory()->owner()->inactive()->create()->id,
        ]))->assertSessionHasErrors(['region_id', 'sub_region_id', 'owner_id']);
    });

    test('inactive choices already in use can stay', function () {
        $branch = Branch::factory()
            ->for(Region::factory()->inactive())
            ->for(SubRegion::factory()->inactive())
            ->for(User::factory()->owner()->inactive(), 'owner')
            ->create();

        $this->put(route('branches.update', $branch), branchData([
            'code' => $branch->code,
            'name' => 'Nama Baru',
            'region_id' => $branch->region_id,
            'sub_region_id' => $branch->sub_region_id,
            'owner_id' => $branch->owner_id,
        ]))->assertSessionHasNoErrors();

        expect($branch->refresh()->name)->toBe('Nama Baru');
    });

    test('malformed choices are refused', function () {
        $this->post(route('branches.store'), branchData(['region_id' => ['x'], 'owner_id' => 'abc', 'latitude' => ['x'], 'longitude' => ['x']]))
            ->assertSessionHasErrors(['region_id', 'owner_id', 'latitude', 'longitude']);
    });

    test('branches can be filtered by region', function () {
        $branch = Branch::factory()->create();
        Branch::factory()->create();

        $this->get(route('branches.index', ['filter' => ['region_id' => $branch->region_id]]))
            ->assertInertia(fn (Assert $page) => $page->has('branches.data', 1)->where('branches.data.0.id', $branch->id));
        $this->get(route('branches.index', ['filter' => ['region_id' => 999]]))
            ->assertInertia(fn (Assert $page) => $page->has('branches.data', 2));
    });

    test('branches with users cannot be deleted', function () {
        $branch = Branch::factory()->create();
        User::factory()->branchUser($branch)->create();

        $this->delete(route('branches.destroy', $branch))->assertRedirect()->assertInertiaFlash('toast.type', 'error');

        expect($branch->fresh())->not->toBeNull();
    });

    test('unused branches can be deleted', function () {
        $branch = Branch::factory()->create();

        $this->delete(route('branches.destroy', $branch))->assertInertiaFlash('toast.type', 'success');

        expect($branch->fresh())->toBeNull();
    });
});
