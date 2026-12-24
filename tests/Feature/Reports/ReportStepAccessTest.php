<?php

use App\Enums\ReportPartType;
use App\Enums\ReportStep;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\ReportEvent;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

test('every role may take its own steps', function (ReportStep $step, array $allowed) {
    $owner = User::factory()->owner()->create();
    $report = MonthlyReport::factory()->for(Branch::factory()->for($owner, 'owner'))->create();

    $users = [
        'admin' => User::factory()->admin()->create(),
        'approver' => User::factory()->approver()->create(),
        'branch user' => User::factory()->branchUser($report->branch)->create(),
        'other branch user' => User::factory()->branchUser()->create(),
        'owner' => $owner,
    ];

    expect(array_keys(array_filter($users, fn (User $user): bool => $user->can('takeStep', [$report, $step]))))->toBe($allowed);
})->with([
    [ReportStep::Submit, ['admin', 'branch user']],
    [ReportStep::TakeBack, ['branch user']],
    [ReportStep::Return, ['admin', 'approver']],
    [ReportStep::Approve, ['admin', 'approver']],
    [ReportStep::Reopen, ['admin', 'approver']],
]);

test('no step is possible for an inactive branch', function (ReportStep $step) {
    $report = MonthlyReport::factory()->for(Branch::factory()->inactive())->create();

    foreach ([
        User::factory()->admin()->create(),
        User::factory()->approver()->create(),
        User::factory()->branchUser($report->branch)->create(),
    ] as $user) {
        expect($user->can('takeStep', [$report, $step]))->toBeFalse();
    }
})->with(ReportStep::cases());

test('a report can be exported once it is submitted, by everyone who may see it', function () {
    $branch = Branch::factory()->create();
    $approver = User::factory()->approver()->create();
    $draft = MonthlyReport::factory()->for($branch)->create();
    $submitted = MonthlyReport::factory()->for($branch)->submitted()->create(['period' => '2026-10-01']);
    $approved = MonthlyReport::factory()->for($branch)->approved()->create(['period' => '2026-09-01']);

    expect($approver->can('exportPdf', $draft))->toBeFalse()
        ->and($approver->can('exportPdf', $submitted))->toBeTrue()
        ->and(User::factory()->branchUser($branch)->create()->can('exportPdf', $approved))->toBeTrue()
        ->and(User::factory()->branchUser()->create()->can('exportPdf', $approved))->toBeFalse();
});

test('admins delete any report together with its history', function (Closure $makeReport) {
    $report = $makeReport();
    ReportEvent::factory()->for($report, 'report')->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('reports.destroy', $report))
        ->assertRedirect(route('reports.index'));

    expect($report->fresh())->toBeNull()
        ->and(ReportEvent::query()->count())->toBe(0);
})->with([
    'submitted' => [fn () => MonthlyReport::factory()->submitted()->create()],
    'approved' => [fn () => MonthlyReport::factory()->approved()->withPart(ReportPartType::Payments)->create()],
    'inactive branch' => [fn () => MonthlyReport::factory()->for(Branch::factory()->inactive())->create()],
]);

test('owners and approvers delete no report', function (string $role) {
    $user = User::factory()->{$role}()->create();
    $report = MonthlyReport::factory()->for(Branch::factory()->state(['owner_id' => $user->id]))->create();

    $this->actingAs($user)->delete(route('reports.destroy', $report))->assertForbidden();
})->with(['owner', 'approver']);

test('the royalty is a share of all revenue', function () {
    $report = MonthlyReport::factory()->create(['registration_revenue' => '1000000.50', 'course_revenue' => '500000.25']);

    expect($report->royalty())->toBe('150000.08')
        ->and(MonthlyReport::factory()->create(['registration_revenue' => '1000'])->royalty())->toBeNull();
});

test('review notes live in the history only', function () {
    expect(Schema::hasColumn('monthly_reports', 'review_note'))->toBeFalse();
});
