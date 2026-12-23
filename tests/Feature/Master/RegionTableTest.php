<?php

use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

function regionNames(string $query): Collection
{
    $response = test()->get(route('regions.index').'?'.$query)->assertOk();

    return collect($response->inertiaProps('regions.data'))->pluck('name');
}

test('searches code and name', function () {
    Region::factory()->create(['code' => '01', 'name' => 'Jakarta']);
    Region::factory()->create(['code' => '02', 'name' => 'Bali']);
    Region::factory()->create(['code' => 'JAK', 'name' => 'Bogor']);

    expect(regionNames('search=jak')->all())->toBe(['Jakarta', 'Bogor']);
});

test('treats wildcards literally', function (string $search, string $match) {
    Region::factory()->create(['name' => $match]);
    Region::factory()->create(['name' => 'CD']);

    expect(regionNames('search='.urlencode($search))->all())->toBe([$match]);
})->with([['%', 'A%B'], ['_', 'A_B'], ['!', 'A!B']]);

test('sorts both ways', function () {
    foreach (['Bali', 'Aceh', 'Jambi'] as $name) {
        Region::factory()->create(['name' => $name]);
    }

    expect(regionNames('sort=name')->all())->toBe(['Aceh', 'Bali', 'Jambi'])
        ->and(regionNames('sort=-name')->all())->toBe(['Jambi', 'Bali', 'Aceh']);
});

test('ignores unknown sort columns', function (string $sort) {
    Region::factory()->create(['code' => 'B', 'name' => 'Second']);
    Region::factory()->create(['code' => 'A', 'name' => 'First']);

    expect(regionNames("sort={$sort}")->all())->toBe(['First', 'Second']);
})->with(['created_at', '--code', '-']);

test('filters by status', function () {
    Region::factory()->create(['name' => 'Active']);
    Region::factory()->inactive()->create(['name' => 'Inactive']);

    expect(regionNames('filter[is_active]=0')->all())->toBe(['Inactive']);
});

test('ignores unknown filters and values', function () {
    Region::factory()->count(2)->create();

    expect(regionNames('filter[id]=1&filter[is_active]=x'))->toHaveCount(2);
});

test('ignores malformed parameters', function () {
    Region::factory()->count(2)->create();

    expect(regionNames('search[]=x&sort[]=y&filter=abc&per_page[]=1&page[]=2'))->toHaveCount(2)
        ->and(regionNames('filter[is_active][]=1&page=-3&per_page=abc'))->toHaveCount(2);
});

test('limits the page size', function () {
    $this->get(route('regions.index', ['per_page' => 1000]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('regions.per_page', 10)
            ->where('table.per_page', 10));
});

test('accepts a listed page size', function () {
    $this->get(route('regions.index', ['per_page' => 25]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('regions.per_page', 25)
            ->where('table.per_page', 25));
});

test('shows the last page when the page no longer exists', function () {
    Region::factory()->count(11)->create();

    $this->get(route('regions.index', ['page' => 9]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('regions.current_page', 2)
            ->has('regions.data', 1));
});

test('shows the last page when the page number is too large to calculate with', function () {
    Region::factory()->count(11)->create();

    $this->get(route('regions.index', ['page' => PHP_INT_MAX]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('regions.current_page', 2)
            ->has('regions.data', 1));
});

test('ignores a search text that is not valid text', function () {
    Region::factory()->count(2)->create();

    $this->get(route('regions.index').'?search=a%C3')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('table.search', '')
            ->has('regions.data', 2));
});

test('keeps the query in page links', function () {
    Region::factory()->count(11)->sequence(fn ($sequence) => ['name' => "Area {$sequence->index}"])->create();

    $this->get(route('regions.index', ['search' => 'a', 'page' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('regions.next_page_url', fn (string $url) => str_contains($url, 'search=a')));
});

test('returns the applied table state', function () {
    $this->get(route('regions.index', ['search' => ' jak ', 'sort' => '-name', 'filter' => ['is_active' => '1', 'id' => '5']]))
        ->assertInertia(fn (Assert $page) => $page->where('table', [
            'search' => 'jak',
            'sort' => '-name',
            'filter' => ['is_active' => '1'],
            'per_page' => 10,
        ]));
});
