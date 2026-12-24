<?php

use App\Models\Branch;
use App\Models\Region;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\AnalysisSample;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the map shows the active branches a user may see', function (Closure $user, array $codes) {
    $sample = AnalysisSample::create();

    $this->actingAs($user($sample))->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('branches', fn ($branches) => $branches->pluck('code')->all() === $codes));
})->with([
    'admin' => [fn () => User::factory()->admin()->create(), ['AAA', 'BBB', 'CCC']],
    'approver' => [fn () => User::factory()->approver()->create(), ['AAA', 'BBB', 'CCC']],
    'owner' => [fn (AnalysisSample $sample) => $sample->owner, ['AAA', 'BBB']],
    'branch user' => [fn (AnalysisSample $sample) => User::factory()->branchUser($sample->branches['BBB'])->create(), ['BBB']],
]);

test('a branch on the map has a region and a position', function () {
    $region = Region::factory()->create(['name' => 'Jakarta']);
    $placed = Branch::factory()->for($region)->create(['code' => 'AAA', 'name' => 'Tebet', 'latitude' => -6.2263, 'longitude' => 106.8586]);
    $unplaced = Branch::factory()->create(['code' => 'BBB', 'name' => 'Dago', 'region_id' => null, 'latitude' => null, 'longitude' => null]);

    $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('branches', [
            ['id' => $placed->id, 'code' => 'AAA', 'name' => 'Tebet', 'region' => 'Jakarta', 'latitude' => -6.2263, 'longitude' => 106.8586],
            ['id' => $unplaced->id, 'code' => 'BBB', 'name' => 'Dago', 'region' => null, 'latitude' => null, 'longitude' => null],
        ]));
});

test('the dashboard opens without any branch', function () {
    $this->actingAs(User::factory()->owner()->create())->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('branches', []));
});
