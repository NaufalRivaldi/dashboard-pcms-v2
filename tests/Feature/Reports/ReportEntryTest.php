<?php

use App\Enums\ReportPartType;
use App\Models\EducationLevel;
use App\Models\MonthlyReport;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->report = MonthlyReport::factory()->create();
    $this->user = User::factory()->branchUser($this->report->branch)->create();
    $this->actingAs($this->user);
});

function enter(ReportPartType $part, array $data): TestResponse
{
    return test()->put(route('reports.parts.enter', [test()->report, $part]), $data);
}

test('payments are entered as two totals', function () {
    $this->report->payments()->create(['type' => 'course', 'amount' => '5']);

    enter(ReportPartType::Payments, ['registration_revenue' => '0', 'course_revenue' => '1500000.50'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.type', 'success');

    expect($this->report->refresh())
        ->registration_revenue->toBe('0.00')
        ->course_revenue->toBe('1500000.50')
        ->and($this->report->payments()->count())->toBe(0);
    $this->assertDatabaseHas('report_parts', ['type' => 'payments', 'source' => 'manual', 'original_filename' => null, 'user_id' => $this->user->id]);
});

test('students are entered per subject', function () {
    [$drum, $violin, $flute] = Subject::factory()->count(3)->create();
    $this->report->subjectCounts()->create(['subject_id' => $flute->id, 'students_count' => 9]);

    enter(ReportPartType::Subjects, ['counts' => [
        ['id' => $drum->id, 'students_count' => 12],
        ['id' => $violin->id, 'students_count' => null],
        ['id' => $flute->id, 'students_count' => 0],
    ]])->assertSessionHasNoErrors();

    expect($this->report->refresh()->active_students_count)->toBe(12)
        ->and($this->report->subjectCounts()->pluck('students_count', 'subject_id')->all())->toBe([$drum->id => 12]);
});

test('students are entered per education level', function () {
    $level = EducationLevel::factory()->create();

    enter(ReportPartType::EducationLevels, ['counts' => [['id' => $level->id, 'students_count' => 8]]])->assertSessionHasNoErrors();

    expect($this->report->educationStudentsCount())->toBe(8)
        ->and($this->report->refresh()->active_students_count)->toBeNull();
});

test('other students are entered as one number', function (ReportPartType $part, string $column) {
    enter($part, ['students_count' => 0])->assertSessionHasNoErrors();

    expect($this->report->refresh()->{$column})->toBe(0);
    $this->assertDatabaseHas('report_parts', ['type' => $part->value, 'source' => 'manual']);
})->with([
    [ReportPartType::NewStudents, 'new_students_count'],
    [ReportPartType::LeavingStudents, 'leaving_students_count'],
    [ReportPartType::OnLeaveStudents, 'on_leave_students_count'],
]);

test('wrong numbers are refused', function (ReportPartType $part, array $data, string $field) {
    enter($part, $data)->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('report_parts');
})->with([
    [ReportPartType::Payments, [], 'registration_revenue'],
    [ReportPartType::Payments, ['registration_revenue' => '-1', 'course_revenue' => '1'], 'registration_revenue'],
    [ReportPartType::Payments, ['registration_revenue' => '1', 'course_revenue' => '1.234'], 'course_revenue'],
    [ReportPartType::Payments, ['registration_revenue' => '1', 'course_revenue' => '10000000000000'], 'course_revenue'],
    [ReportPartType::Payments, ['registration_revenue' => '1', 'course_revenue' => ['1']], 'course_revenue'],
    [ReportPartType::NewStudents, [], 'students_count'],
    [ReportPartType::NewStudents, ['students_count' => 'x'], 'students_count'],
    [ReportPartType::NewStudents, ['students_count' => -1], 'students_count'],
    [ReportPartType::NewStudents, ['students_count' => 1000000], 'students_count'],
    [ReportPartType::Subjects, [], 'counts'],
    [ReportPartType::Subjects, ['counts' => 'x'], 'counts'],
    [ReportPartType::Subjects, ['counts' => ['x']], 'counts.0.id'],
    [ReportPartType::Subjects, ['counts' => [['id' => 999, 'students_count' => 1]]], 'counts.0.id'],
]);

test('a subject is counted once', function () {
    $row = ['id' => Subject::factory()->create()->id, 'students_count' => 1];

    enter(ReportPartType::Subjects, ['counts' => [$row, $row]])->assertSessionHasErrors('counts.0.id');
    enter(ReportPartType::Subjects, ['counts' => [[...$row, 'students_count' => -1]]])->assertSessionHasErrors('counts.0.students_count');
});

test('an inactive subject is only accepted when the report already uses it', function () {
    $subject = Subject::factory()->inactive()->create(['name' => 'BIOLA']);
    $data = ['counts' => [['id' => $subject->id, 'students_count' => 3]]];

    enter(ReportPartType::Subjects, $data)->assertSessionHasErrors('counts.0.id');

    $this->report->subjectCounts()->create(['subject_id' => $subject->id, 'students_count' => 1]);
    enter(ReportPartType::Subjects, $data)->assertSessionHasNoErrors();

    expect($this->report->refresh()->active_students_count)->toBe(3);
});

test('the page offers active subjects and those the report uses', function () {
    $active = Subject::factory()->create(['name' => 'DRUM']);
    $used = Subject::factory()->inactive()->create(['name' => 'BIOLA']);
    Subject::factory()->inactive()->create();
    $level = EducationLevel::factory()->create(['name' => 'SD']);
    $this->report->subjectCounts()->create(['subject_id' => $used->id, 'students_count' => 1]);

    $this->get(route('reports.show', $this->report))->assertInertia(fn (Assert $page) => $page
        ->where('options.subjects', [['id' => $used->id, 'name' => 'BIOLA'], ['id' => $active->id, 'name' => 'DRUM']])
        ->where('options.education_levels', [['id' => $level->id, 'name' => 'SD']]));
});

test('only those who may change the report can enter numbers', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create());

    enter(ReportPartType::NewStudents, ['students_count' => 1])->assertForbidden();
})->with(['owner', 'approver', 'branchUser']);

test('a submitted report cannot be changed', function () {
    $this->report = MonthlyReport::factory()->submitted()->for($this->report->branch)->create(['period' => '2026-10-01']);

    enter(ReportPartType::NewStudents, ['students_count' => 1])->assertForbidden();
});
