<?php

use App\Enums\ReportPartType;
use App\Models\Branch;
use App\Models\EducationLevel;
use App\Models\MonthlyReport;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('users see the reports of the branches they may see', function () {
    $owner = User::factory()->owner()->create();
    [$first, $second, $other] = [
        Branch::factory()->for($owner, 'owner')->create(),
        Branch::factory()->for($owner, 'owner')->create(),
        Branch::factory()->create(),
    ];
    foreach ([$first, $second, $other] as $branch) {
        MonthlyReport::factory()->for($branch)->create();
    }

    $visibleTo = fn (User $user): array => MonthlyReport::visibleTo($user)->orderBy('branch_id')->pluck('branch_id')->all();

    expect($visibleTo(User::factory()->admin()->create()))->toBe([$first->id, $second->id, $other->id])
        ->and($visibleTo(User::factory()->approver()->create()))->toBe([$first->id, $second->id, $other->id])
        ->and($visibleTo($owner))->toBe([$first->id, $second->id])
        ->and($visibleTo(User::factory()->branchUser($other)->create()))->toBe([$other->id])
        ->and($visibleTo(User::factory()->branchUser()->create(['branch_id' => null])))->toBe([]);
});

test('only admins and the own branch may change a draft', function () {
    $owner = User::factory()->owner()->create();
    $branch = Branch::factory()->for($owner, 'owner')->create();
    $report = MonthlyReport::factory()->for($branch)->create();
    $branchUser = User::factory()->branchUser($branch)->create();
    $otherUser = User::factory()->branchUser()->create();

    foreach (['update', 'delete'] as $ability) {
        expect(User::factory()->admin()->create()->can($ability, $report))->toBeTrue()
            ->and($branchUser->can($ability, $report))->toBeTrue()
            ->and($otherUser->can($ability, $report))->toBeFalse()
            ->and($owner->can($ability, $report))->toBeFalse()
            ->and(User::factory()->approver()->create()->can($ability, $report))->toBeFalse();
    }

    expect($branchUser->can('view', $report))->toBeTrue()
        ->and($owner->can('view', $report))->toBeTrue()
        ->and($otherUser->can('view', $report))->toBeFalse();
});

test('nobody changes a report that is not a draft or whose branch is inactive', function (Closure $makeReport) {
    $report = $makeReport();

    foreach ([User::factory()->admin()->create(), User::factory()->branchUser($report->branch)->create()] as $user) {
        expect($user->can('update', $report))->toBeFalse()
            ->and($user->can('delete', $report))->toBe($user->isAdmin())
            ->and($user->can('view', $report))->toBeTrue();
    }
})->with([
    'submitted' => [fn () => MonthlyReport::factory()->submitted()->create()],
    'approved' => [fn () => MonthlyReport::factory()->approved()->create()],
    'inactive branch' => [fn () => MonthlyReport::factory()->for(Branch::factory()->inactive())->create()],
]);

test('admins and users of an active branch may start reports', function () {
    $can = fn (User $user): bool => $user->can('create', MonthlyReport::class);

    expect($can(User::factory()->admin()->create()))->toBeTrue()
        ->and($can(User::factory()->branchUser()->create()))->toBeTrue()
        ->and($can(User::factory()->branchUser(Branch::factory()->inactive()->create())->create()))->toBeFalse()
        ->and($can(User::factory()->branchUser()->create(['branch_id' => null])))->toBeFalse()
        ->and($can(User::factory()->owner()->create()))->toBeFalse()
        ->and($can(User::factory()->approver()->create()))->toBeFalse();
});

test('a branch has one report per month', function () {
    $report = MonthlyReport::factory()->create();

    MonthlyReport::factory()->for($report->branch)->create(['period' => $report->period]);
})->throws(UniqueConstraintViolationException::class);

test('the month is stored as its first day', function () {
    $report = MonthlyReport::factory()->create(['period' => '2026-11-17'])->refresh();

    expect($report->period->toDateString())->toBe('2026-11-01')
        ->and(MonthlyReport::where('period', '2026-11-01')->exists())->toBeTrue();
});

test('the details are deleted with their report', function () {
    $report = MonthlyReport::factory()->withPart(ReportPartType::Payments)->create();
    $report->payments()->create(['type' => 'course', 'amount' => '1000']);
    $report->subjectCounts()->create(['subject_id' => Subject::factory()->create()->id, 'students_count' => 1]);
    $report->educationCounts()->create(['education_level_id' => EducationLevel::factory()->create()->id, 'students_count' => 1]);

    $report->delete();

    foreach (['report_parts', 'report_payments', 'report_subject_counts', 'report_education_counts'] as $table) {
        $this->assertDatabaseEmpty($table);
    }
});

test('records that a report uses cannot be deleted', function () {
    $report = MonthlyReport::factory()->create();
    $subject = Subject::factory()->create();
    $level = EducationLevel::factory()->create();
    $report->subjectCounts()->create(['subject_id' => $subject->id, 'students_count' => 1]);
    $report->educationCounts()->create(['education_level_id' => $level->id, 'students_count' => 1]);
    $this->actingAs(User::factory()->admin()->create());

    $this->delete(route('branches.destroy', $report->branch))->assertInertiaFlash('toast.type', 'error');
    $this->delete(route('subjects.destroy', $subject))->assertInertiaFlash('toast.type', 'error');
    $this->delete(route('education-levels.destroy', $level))->assertInertiaFlash('toast.type', 'error');
});

test('warns when subjects and education levels have different totals', function () {
    $report = MonthlyReport::factory()
        ->withPart(ReportPartType::Subjects)
        ->withPart(ReportPartType::EducationLevels)
        ->create(['active_students_count' => 214]);
    $report->educationCounts()->create(['education_level_id' => EducationLevel::factory()->create()->id, 'students_count' => 212]);

    app()->setLocale('en');

    expect($report->warnings())->toBe(['Subjects count 214 students, education levels count 212.']);
});

test('warns when more students changed than are active', function (string $column) {
    $report = MonthlyReport::factory()->create(['active_students_count' => 4, $column => 5]);

    expect($report->warnings())->toHaveCount(1);
})->with(['new_students_count', 'leaving_students_count', 'on_leave_students_count']);

test('does not warn about totals that are equal or missing', function () {
    expect(MonthlyReport::factory()->create(['active_students_count' => 4])->warnings())->toBe([])
        ->and(MonthlyReport::factory()->create(['new_students_count' => 5])->warnings())->toBe([])
        ->and(MonthlyReport::factory()->create(['active_students_count' => 5, 'new_students_count' => 5])->warnings())->toBe([]);
});
