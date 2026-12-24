<?php

use App\Actions\Reports\TakeReportStep;
use App\Enums\ReportStep;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Notifications\ReportStepTaken;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mime\Email;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['code' => 'KMG', 'name' => 'Kemang']);
    $this->submitter = User::factory()->branchUser($this->branch)->create();
    $this->approver = User::factory()->approver()->create(['name' => 'Budi Contoh']);
    $this->report = MonthlyReport::factory()->for($this->branch)->submitted()->create([
        'submitted_by' => $this->submitter->id, 'registration_revenue' => '1234567', 'course_revenue' => '0',
    ]);
});

function step(ReportStep $step, User $user, ?string $note = null): bool
{
    $report = test()->report;

    return app(TakeReportStep::class)->handle($report, $step, $user, $report->lastEventId(), $note);
}

function sentMail(): Email
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
}

test('the submitter hears about a review', function (ReportStep $step) {
    Notification::fake();
    $this->report->forceFill(['status' => $step->startsAt()])->save();

    step($step, $this->approver, 'Cek LA06');

    Notification::assertSentToTimes($this->submitter, ReportStepTaken::class, 1);
    Notification::assertCount(1);
})->with([ReportStep::Return, ReportStep::Approve, ReportStep::Reopen]);

test('taking a report back tells nobody', function () {
    Notification::fake();

    expect(step(ReportStep::TakeBack, $this->submitter))->toBeTrue();

    Notification::assertNothingSent();
});

test('nobody hears about their own action or a refused step', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $this->report->forceFill(['submitted_by' => $admin->id])->save();

    expect(step(ReportStep::Reopen, $admin, 'x'))->toBeFalse()
        ->and(step(ReportStep::Approve, $admin))->toBeTrue();

    Notification::assertNothingSent();
});

test('the branch hears about it when the submitter has left', function (array $change) {
    Notification::fake();
    $this->submitter->forceFill(isset($change['branch_id']) ? ['branch_id' => Branch::factory()->create()->id] : $change)->save();
    $colleague = User::factory()->branchUser($this->branch)->create();
    User::factory()->branchUser($this->branch)->inactive()->create();
    User::factory()->branchUser()->create();

    step(ReportStep::Return, $this->approver, 'Cek LA06');

    Notification::assertSentTo($colleague, ReportStepTaken::class);
    Notification::assertCount(1);
})->with([
    'deactivated' => [['is_active' => false]],
    'moved to another branch' => [['branch_id' => true]],
]);

test('the email is in the language of the recipient', function (string $locale, string $subject, string $month) {
    $this->submitter->update(['locale' => $locale]);
    $this->report->update(['period' => '2026-08-01']);

    step(ReportStep::Approve, $this->approver);

    expect(sentMail()->getSubject())->toBe($subject)
        ->and(sentMail()->getHtmlBody())->toContain($month, 'Kemang', 'Budi Contoh', route('reports.show', $this->report))
        ->not->toContain('1234567', '1.234.567', '1,234,567');
})->with([
    ['id', 'Laporan disetujui: KMG, Agustus 2026', 'Agustus 2026'],
    ['en', 'Report approved: KMG, August 2026', 'August 2026'],
]);

test('a note is shown exactly as typed', function () {
    step(ReportStep::Return, $this->approver, "Cek <b>LA06</b>\n\n# Judul [klik](https://jahat.test)\n**tebal**");

    $html = sentMail()->getHtmlBody();

    expect($html)->toContain('&lt;b&gt;LA06&lt;/b&gt;', '# Judul [klik](https://jahat.test)', '**tebal**')
        ->not->toContain('<b>LA06', 'href="https://jahat.test"')
        ->and(sentMail()->getTextBody())->toContain("\n**tebal**")->not->toContain('<br', '<div');
});

test('emails are sent from the queue after the step is saved', function () {
    $notification = new ReportStepTaken($this->report, ReportStep::Approve, $this->approver);

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->afterCommit)->toBeTrue();
});

test('a note with emoji and accents is sent', function () {
    step(ReportStep::Return, $this->approver, "Sudah bagus ✅ 😅\nCek Å");

    expect(sentMail()->getHtmlBody())->toContain('Sudah bagus ✅ 😅', 'Cek Å');
});
