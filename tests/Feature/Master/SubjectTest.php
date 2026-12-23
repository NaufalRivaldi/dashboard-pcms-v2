<?php

use App\Models\Subject;
use App\Models\SubjectAlias;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  list<string>  $aliases
 * @return array{name: string, aliases: list<string>, is_active: bool}
 */
function subjectData(string $name, array $aliases = []): array
{
    return ['name' => $name, 'aliases' => $aliases, 'is_active' => true];
}

function subject(string $name, string ...$aliases): Subject
{
    $subject = Subject::factory()->create(['name' => $name]);

    foreach ($aliases as $alias) {
        $subject->aliases()->create(['name' => $alias]);
    }

    return $subject;
}

/**
 * @return list<string>
 */
function aliasesOf(Subject $subject): array
{
    return $subject->aliases()->orderBy('name')->pluck('name')->all();
}

test('only admins can manage subjects', function (string $state) {
    $subject = Subject::factory()->create();
    $this->actingAs(User::factory()->{$state}()->create());

    $this->get(route('subjects.index'))->assertForbidden();
    $this->post(route('subjects.store'), subjectData('VOCAL'))->assertForbidden();
    $this->put(route('subjects.update', $subject), subjectData('VOCAL'))->assertForbidden();
    $this->delete(route('subjects.destroy', $subject))->assertForbidden();
})->with(['owner', 'approver', 'branchUser']);

describe('as an admin', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    test('admins see subjects with their spellings', function () {
        $subject = subject('VOCAL', 'VOKAL', 'VOCALS');

        $this->get(route('subjects.index'))->assertInertia(fn (Assert $page) => $page
            ->component('master/subjects/index')
            ->where('subjects.data', [[
                'id' => $subject->id,
                'name' => 'VOCAL',
                'is_active' => true,
                'aliases' => ['VOCALS', 'VOKAL'],
            ]]));
    });

    test('admins can create a subject with spellings', function () {
        $this->post(route('subjects.store'), subjectData('# vocal', ['vokal', 'VOKAL', '', 'Vocal']))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Materi dibuat.']);

        $subject = Subject::query()->sole();

        expect($subject->name)->toBe('VOCAL')
            ->and(aliasesOf($subject))->toBe(['VOKAL']);
    });

    test('a name that is empty after cleaning is refused', function () {
        $this->post(route('subjects.store'), subjectData('##'))->assertSessionHasErrors('name');
    });

    test('malformed names and spellings are refused', function () {
        $this->post(route('subjects.store'), ['name' => ['x'], 'aliases' => 'x', 'is_active' => true])
            ->assertSessionHasErrors(['name', 'aliases']);
        $this->post(route('subjects.store'), ['name' => 'DRUM', 'aliases' => [['x']], 'is_active' => true])
            ->assertSessionHasErrors('aliases.0');
    });

    test('names and spellings belong to one subject', function (string $name, array $aliases, string $field) {
        subject('VOCAL', 'VOKAL');

        $this->post(route('subjects.store'), subjectData($name, $aliases))
            ->assertSessionHasErrors([$field]);

        expect(session('errors')->first($field))->toContain('VOCAL')
            ->and(Subject::query()->count())->toBe(1);
    })->with([
        'its name as name' => ['vocal', [], 'name'],
        'its spelling as name' => ['# vokal', [], 'name'],
        'its name as spelling' => ['CHOIR', ['vocal'], 'aliases.0'],
        'its spelling as spelling' => ['CHOIR', ['KOOR', '-Vokal'], 'aliases.1'],
    ]);

    test('a subject can swap its own name and spelling', function () {
        $subject = subject('VOCAL', 'VOKAL');

        $this->put(route('subjects.update', $subject), subjectData('VOKAL', ['VOCAL']))->assertSessionHasNoErrors();

        expect($subject->refresh()->name)->toBe('VOKAL')
            ->and(aliasesOf($subject))->toBe(['VOCAL']);
    });

    test('renaming keeps the old name as a spelling', function () {
        $subject = subject('HOBY');

        $this->put(route('subjects.update', $subject), subjectData('HOBBY'))->assertSessionHasNoErrors();

        expect(aliasesOf($subject))->toBe(['HOBY']);
    });

    test('a spelling can be removed', function () {
        $subject = subject('VOCAL', 'VOKAL');

        $this->put(route('subjects.update', $subject), subjectData('VOCAL'))->assertSessionHasNoErrors();

        expect(aliasesOf($subject))->toBe([]);
    });

    test('search finds spellings', function () {
        subject('VOCAL', 'VOKAL', 'VOKALIS');
        subject('DRUM', 'DRUM 100%');

        $this->get(route('subjects.index', ['search' => 'vokal']))
            ->assertInertia(fn (Assert $page) => $page->has('subjects.data', 1)->where('subjects.data.0.name', 'VOCAL'));
        $this->get(route('subjects.index', ['search' => '%']))
            ->assertInertia(fn (Assert $page) => $page->has('subjects.data', 1)->where('subjects.data.0.name', 'DRUM'));
    });

    test('searching spellings keeps the other filters', function () {
        subject('VOCAL', 'VOKAL')->update(['is_active' => false]);

        $this->get(route('subjects.index', ['search' => 'vokal', 'filter' => ['is_active' => '1']]))
            ->assertInertia(fn (Assert $page) => $page->has('subjects.data', 0));
    });

    test('deleting a subject removes its spellings', function () {
        $subject = subject('VOCAL', 'VOKAL');

        $this->delete(route('subjects.destroy', $subject))->assertInertiaFlash('toast.type', 'success');

        expect(Subject::query()->count())->toBe(0)
            ->and(SubjectAlias::query()->count())->toBe(0);
    });
});
