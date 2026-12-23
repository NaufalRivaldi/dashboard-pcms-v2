<?php

use App\Models\Branch;
use App\Models\User;

test('admins and approvers see every branch', function (string $state) {
    Branch::factory()->count(3)->create();

    expect(Branch::visibleTo(User::factory()->{$state}()->create())->count())->toBe(3);
})->with(['admin', 'approver']);

test('owners see only the branches they own', function () {
    $owner = User::factory()->owner()->create();
    $owned = Branch::factory()->for($owner, 'owner')->create();
    Branch::factory()->create();

    expect(Branch::visibleTo($owner)->pluck('id')->all())->toBe([$owned->id]);
});

test('branch users see only their own branch', function () {
    $branch = Branch::factory()->create();
    Branch::factory()->create();

    expect(Branch::visibleTo(User::factory()->branchUser($branch)->create())->pluck('id')->all())->toBe([$branch->id]);
});

test('a branch user without a branch sees nothing', function () {
    Branch::factory()->count(2)->create();
    $user = User::factory()->branchUser()->create(['branch_id' => null]);

    expect(Branch::visibleTo($user)->count())->toBe(0);
});
