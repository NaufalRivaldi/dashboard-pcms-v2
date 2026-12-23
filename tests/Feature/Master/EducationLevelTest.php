<?php

use App\Models\EducationLevel;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function educationLevelData(array $changes = []): array
{
    return ['name' => 'SD', 'color' => null, 'sort_order' => 2, ...$changes];
}

test('only admins can manage education levels', function (string $state) {
    $level = EducationLevel::factory()->create();
    $this->actingAs(User::factory()->{$state}()->create());

    $this->get(route('education-levels.index'))->assertForbidden();
    $this->post(route('education-levels.store'), educationLevelData())->assertForbidden();
    $this->put(route('education-levels.update', $level), educationLevelData())->assertForbidden();
    $this->delete(route('education-levels.destroy', $level))->assertForbidden();
})->with(['owner', 'approver', 'branchUser']);

describe('as an admin', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('education levels are listed in their own order', function () {
        EducationLevel::factory()->create(['name' => 'SD', 'sort_order' => 2]);
        EducationLevel::factory()->create(['name' => 'TK', 'sort_order' => 1]);

        $this->get(route('education-levels.index'))->assertInertia(fn (Assert $page) => $page
            ->component('master/education-levels/index')
            ->where('educationLevels.data.0.name', 'TK')
            ->where('educationLevels.data.1.name', 'SD'));
    });

    test('admins can create an education level', function () {
        $this->post(route('education-levels.store'), educationLevelData(['name' => ' sd ', 'color' => '#FF2E2E']))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Tingkat pendidikan dibuat.']);

        expect(EducationLevel::query()->sole())
            ->name->toBe('SD')
            ->color->toBe('#ff2e2e')
            ->sort_order->toBe(2);
    });

    test('names are unique after cleaning', function () {
        $level = EducationLevel::factory()->create(['name' => 'SD']);

        $this->post(route('education-levels.store'), educationLevelData(['name' => '# sd']))->assertSessionHasErrors('name');
        $this->put(route('education-levels.update', $level), educationLevelData(['name' => 'sd']))->assertSessionHasNoErrors();
    });

    test('the color can be removed', function () {
        $level = EducationLevel::factory()->create(['color' => '#ff2e2e']);

        $this->put(route('education-levels.update', $level), educationLevelData())->assertSessionHasNoErrors();

        expect($level->refresh()->color)->toBeNull();
    });

    test('invalid values are refused', function (string $field, mixed $value) {
        $this->post(route('education-levels.store'), educationLevelData([$field => $value]))->assertSessionHasErrors($field);
    })->with([
        ['name', '##'],
        ['name', ['x']],
        ['color', 'red'],
        ['color', '#fff'],
        ['color', ['x']],
        ['sort_order', -1],
        ['sort_order', 1000],
        ['sort_order', 'x'],
        ['sort_order', null],
    ]);

    test('unused education levels can be deleted', function () {
        $level = EducationLevel::factory()->create();

        $this->delete(route('education-levels.destroy', $level))->assertInertiaFlash('toast.type', 'success');

        expect($level->fresh())->toBeNull();
    });
});
