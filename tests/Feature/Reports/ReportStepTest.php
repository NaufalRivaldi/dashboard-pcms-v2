<?php

use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use App\Enums\ReportStep;
use App\Models\MonthlyReport;
use App\Models\ReportEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * @param  array<string, mixed>  $data
 */
function takeStep(MonthlyReport $report, ReportStep $step, User $user, array $data = []): TestResponse
{
    return test()->actingAs($user)->from(route('reports.show', $report))->post(route('reports.step', [$report, $step]), [
        'last_event_id' => $report->events()->max('id'),
        'note' => $step->needsNote() ? 'Please check LA06.' : null,
        ...$data,
    ]);
}

/**
 * @param  list<ReportPartType>  $without
 */
function completeReport(array $without = []): MonthlyReport
{
    $factory = MonthlyReport::factory();

    foreach (ReportPartType::cases() as $type) {
        if (! in_array($type, $without, true)) {
            $factory = $factory->withPart($type);
        }
    }

    return $factory->create(['new_students_count' => 7]);
}

function branchUserOf(MonthlyReport $report): User
{
    return User::factory()->branchUser($report->branch)->create();
}

beforeEach(fn () => $this->approver = User::factory()->approver()->create());

test('a branch submits a complete report', function () {
    $this->freezeSecond();
    $report = completeReport();
    $user = branchUserOf($report);

    takeStep($report, ReportStep::Submit, $user)
        ->assertRedirect(route('reports.show', $report))
        ->assertInertiaFlash('toast.type', 'success');

    $report->refresh();
    $event = $report->events()->sole();

    expect($report->status)->toBe(ReportStatus::Submitted)
        ->and($report->submitted_by)->toBe($user->id)
        ->and($report->submitted_at->equalTo(now()))->toBeTrue()
        ->and($report->approved_by)->toBeNull()
        ->and($event->step)->toBe(ReportStep::Submit)
        ->and($event->user_id)->toBe($user->id)
        ->and($event->note)->toBeNull();
});

test('an approver approves a submitted report', function () {
    $this->freezeSecond();
    $report = MonthlyReport::factory()->submitted()->create();
    $submitter = $report->submitted_by;

    takeStep($report, ReportStep::Approve, $this->approver, ['note' => 'ignored'])->assertInertiaFlash('toast.type', 'success');

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::Approved)
        ->and($report->submitted_by)->toBe($submitter)
        ->and($report->approved_by)->toBe($this->approver->id)
        ->and($report->approved_at->equalTo(now()))->toBeTrue()
        ->and($report->events()->sole()->note)->toBeNull();
});

test('a report becomes an empty-handed draft again', function (Closure $makeReport, ReportStep $step, ?string $note) {
    $report = $makeReport();
    $user = $step === ReportStep::TakeBack ? branchUserOf($report) : $this->approver;

    takeStep($report, $step, $user)->assertInertiaFlash('toast.type', 'success');

    expect($report->refresh()->only(['status', 'submitted_by', 'submitted_at', 'approved_by', 'approved_at']))->toBe([
        'status' => ReportStatus::Draft, 'submitted_by' => null, 'submitted_at' => null, 'approved_by' => null, 'approved_at' => null,
    ])->and($report->events()->sole()->only(['step', 'user_id', 'note']))->toBe([
        'step' => $step, 'user_id' => $user->id, 'note' => $note,
    ]);
})->with([
    'take back' => [fn () => MonthlyReport::factory()->submitted()->create(), ReportStep::TakeBack, null],
    'return' => [fn () => MonthlyReport::factory()->submitted()->create(), ReportStep::Return, 'Please check LA06.'],
    'reopen' => [fn () => MonthlyReport::factory()->approved()->create(), ReportStep::Reopen, 'Please check LA06.'],
]);

test('a step from the wrong status changes nothing', function (ReportStep $step, ReportStatus $status) {
    $report = completeReport();
    $report->forceFill(['status' => $status])->save();
    $user = $step === ReportStep::TakeBack ? branchUserOf($report) : User::factory()->admin()->create();

    takeStep($report, $step, $user)
        ->assertRedirect(route('reports.show', $report))
        ->assertInertiaFlash('toast.type', 'error');

    expect($report->refresh()->status)->toBe($status)->and($report->events()->count())->toBe(0);
})->with(function () {
    foreach (ReportStep::cases() as $step) {
        foreach (ReportStatus::cases() as $status) {
            if ($status !== $step->startsAt()) {
                yield "{$step->value} from {$status->value}" => [$step, $status];
            }
        }
    }
});

test('a report that was changed and submitted again is not approved from an old page', function () {
    $report = completeReport();
    $user = branchUserOf($report);
    takeStep($report, ReportStep::Submit, $user);
    $seenByApprover = $report->events()->max('id');
    takeStep($report, ReportStep::TakeBack, $user);
    takeStep($report, ReportStep::Submit, $user);

    takeStep($report, ReportStep::Approve, $this->approver, ['last_event_id' => $seenByApprover])
        ->assertRedirect(route('reports.show', $report))
        ->assertInertiaFlash('toast.type', 'error');

    expect($report->refresh()->status)->toBe(ReportStatus::Submitted)->and($report->events()->count())->toBe(3);
});

test('the page must say which history it showed', function () {
    $report = MonthlyReport::factory()->submitted()->create();

    $this->actingAs($this->approver)
        ->post(route('reports.step', [$report, ReportStep::Approve]))
        ->assertInvalid('last_event_id');
});

test('payments, subjects and education levels cannot be missing', function (ReportPartType $type, string $name) {
    app()->setLocale('en');
    $report = completeReport(without: [$type]);
    $user = branchUserOf($report);
    $user->update(['locale' => 'en']);

    takeStep($report, ReportStep::Submit, $user, ['confirmed_zero' => ['new_students']])
        ->assertInvalid(['parts' => $name]);

    expect($report->refresh()->status)->toBe(ReportStatus::Draft)->and($report->events()->count())->toBe(0);
})->with([
    [ReportPartType::Payments, 'Payments'],
    [ReportPartType::Subjects, 'Subjects'],
    [ReportPartType::EducationLevels, 'Education levels'],
]);

test('missing students must be confirmed as zero', function () {
    $report = completeReport(without: [ReportPartType::LeavingStudents, ReportPartType::OnLeaveStudents]);
    $user = branchUserOf($report);

    takeStep($report, ReportStep::Submit, $user, ['confirmed_zero' => ['leaving_students']])->assertInvalid('confirmed_zero');
    expect($report->refresh()->status)->toBe(ReportStatus::Draft)->and($report->parts()->count())->toBe(4);

    takeStep($report, ReportStep::Submit, $user, ['confirmed_zero' => ['leaving_students', 'on_leave_students']])->assertValid();
    $part = $report->refresh()->parts()->where('type', ReportPartType::OnLeaveStudents)->sole();

    expect($report->status)->toBe(ReportStatus::Submitted)
        ->and($report->leaving_students_count)->toBe(0)
        ->and($report->on_leave_students_count)->toBe(0)
        ->and($part->source)->toBe(ReportPartSource::ConfirmedZero)
        ->and($part->user_id)->toBe($user->id);
});

test('confirming zero does not touch a part that was filled in the meantime', function () {
    $report = completeReport();

    takeStep($report, ReportStep::Submit, branchUserOf($report), ['confirmed_zero' => ['new_students']])->assertValid();

    expect($report->refresh()->new_students_count)->toBe(7)
        ->and($report->parts()->where('type', ReportPartType::NewStudents)->sole()->source)->toBe(ReportPartSource::Uploaded);
});

test('only student numbers can be confirmed as zero', function () {
    $report = completeReport(without: [ReportPartType::Payments]);

    takeStep($report, ReportStep::Submit, branchUserOf($report), ['confirmed_zero' => ['payments']])->assertInvalid('confirmed_zero.0');
});

test('returning and reopening need a note of a reasonable length', function (ReportStep $step, Closure $makeReport, ?string $note) {
    $report = $makeReport();

    takeStep($report, $step, $this->approver, ['note' => $note])->assertInvalid('note');

    expect($report->refresh()->status)->toBe($step->startsAt());
})->with([
    'return' => [ReportStep::Return, fn () => MonthlyReport::factory()->submitted()->create()],
    'reopen' => [ReportStep::Reopen, fn () => MonthlyReport::factory()->approved()->create()],
])->with([null, '   ', str_repeat('a', 1001)]);

test('users cannot take the steps of others', function () {
    $report = MonthlyReport::factory()->submitted()->create();

    takeStep($report, ReportStep::Approve, branchUserOf($report))->assertForbidden();
    takeStep($report, ReportStep::TakeBack, User::factory()->branchUser()->create())->assertForbidden();
    takeStep($report, ReportStep::Return, User::factory()->owner()->create())->assertForbidden();

    expect($report->refresh()->status)->toBe(ReportStatus::Submitted);
});

test('a report goes the whole way with everything in its history', function () {
    $report = completeReport(without: [ReportPartType::OnLeaveStudents]);
    $user = branchUserOf($report);
    $enter = fn (int $students): TestResponse => $this->actingAs($user)
        ->put(route('reports.parts.enter', [$report, ReportPartType::OnLeaveStudents]), ['students_count' => $students]);

    takeStep($report, ReportStep::Submit, $user, ['confirmed_zero' => ['on_leave_students']]);
    $enter(3)->assertForbidden();
    takeStep($report, ReportStep::Return, $this->approver);
    $enter(4)->assertRedirect();
    takeStep($report, ReportStep::Submit, $user);
    takeStep($report, ReportStep::Approve, $this->approver);
    $enter(5)->assertForbidden();
    takeStep($report, ReportStep::Reopen, $this->approver);
    takeStep($report, ReportStep::Submit, $user);
    takeStep($report, ReportStep::Approve, $this->approver);

    expect($report->refresh()->status)->toBe(ReportStatus::Approved)
        ->and($report->on_leave_students_count)->toBe(4)
        ->and($report->events()->orderBy('id')->pluck('step')->all())->toBe([
            ReportStep::Submit, ReportStep::Return, ReportStep::Submit, ReportStep::Approve,
            ReportStep::Reopen, ReportStep::Submit, ReportStep::Approve,
        ]);
});

test('the page offers the steps that are possible now', function (string $status, string $role, array $steps, bool $export) {
    $report = MonthlyReport::factory()->create();
    $report->forceFill(['status' => $status])->save();
    $user = $role === 'branchUser' ? branchUserOf($report) : User::factory()->{$role}()->create();

    $this->actingAs($user)->get(route('reports.show', $report))->assertInertia(fn ($page) => $page
        ->where('can.steps', $steps)
        ->where('can.export', $export));
})->with([
    ['draft', 'branchUser', ['submit'], false],
    ['draft', 'admin', ['submit'], false],
    ['draft', 'approver', [], false],
    ['submitted', 'branchUser', ['take_back'], true],
    ['submitted', 'approver', ['return', 'approve'], true],
    ['submitted', 'admin', ['return', 'approve'], true],
    ['approved', 'branchUser', [], true],
    ['approved', 'approver', ['reopen'], true],
]);

test('the page shows the history, newest first, with a fixed number of queries', function () {
    $report = MonthlyReport::factory()->create();
    $first = ReportEvent::factory()->for($report, 'report')->create();
    $this->actingAs($this->approver);
    $countQueries = function () use ($report): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('reports.show', $report))->assertOk();

        return count(DB::getQueryLog());
    };
    $before = $countQueries();
    ReportEvent::factory()->count(5)->for($report, 'report')->create();
    $last = ReportEvent::factory()->for($report, 'report')->create(['step' => ReportStep::Return, 'note' => 'Cek <b>LA06</b>']);

    expect($countQueries())->toBe($before);

    $this->get(route('reports.show', $report))->assertInertia(fn ($page) => $page
        ->where('report.last_event_id', $last->id)
        ->has('report.events', 7)
        ->where('report.events.0.step', 'return')
        ->where('report.events.0.user', $last->user->name)
        ->where('report.events.0.note', 'Cek <b>LA06</b>')
        ->where('report.events.6.id', $first->id));
});
