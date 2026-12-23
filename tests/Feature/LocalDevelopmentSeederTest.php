<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\LocalDevelopmentSeeder;

test('the local seeder creates one active user per role', function () {
    $this->seed(LocalDevelopmentSeeder::class);

    $activeRoles = User::query()->where('is_active', true)->get()->map(fn (User $user) => $user->role);

    expect($activeRoles->all())->toEqualCanonicalizing(UserRole::cases())
        ->and(Branch::query()->count())->toBeGreaterThan(0);
});

test('the local seeder refuses to run in production', function () {
    $this->app['env'] = 'production';

    expect(fn () => app(LocalDevelopmentSeeder::class)->run())->toThrow(RuntimeException::class)
        ->and(User::query()->count())->toBe(0);
});
