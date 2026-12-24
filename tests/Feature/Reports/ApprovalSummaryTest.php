<?php

use App\Enums\ReportStatus;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Notifications\ReportsAwaitingApproval;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

function sendApprovalSummary(): void
{
    test()->artisan('reports:send-approval-summary')->assertSuccessful();
}

test('only active approvers get the summary', function () {
    Notification::fake();
    MonthlyReport::factory()->submitted()->create();
    $approvers = User::factory()->approver()->count(2)->create();
    User::factory()->approver()->inactive()->create();
    User::factory()->admin()->create();
    User::factory()->owner()->create();

    sendApprovalSummary();

    Notification::assertSentTo($approvers, ReportsAwaitingApproval::class);
    Notification::assertCount(2);
});

test('nothing is sent when no report is waiting', function () {
    Notification::fake();
    User::factory()->approver()->create();
    MonthlyReport::factory()->create();
    MonthlyReport::factory()->approved()->create();
    MonthlyReport::factory()->submitted()->for(Branch::factory()->inactive())->create();

    sendApprovalSummary();

    Notification::assertNothingSent();
});

test('the summary lists the reports that wait longest', function () {
    User::factory()->approver()->create(['locale' => 'en']);

    foreach (range(1, 23) as $day) {
        MonthlyReport::factory()->submitted()
            ->for(Branch::factory()->state(['code' => sprintf('B%02d', $day), 'name' => "Cabang {$day}"]))
            ->create(['submitted_at' => now()->subDays($day)]);
    }

    sendApprovalSummary();

    $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    preg_match_all('/B\d\d(?= - )/', $mail->getHtmlBody(), $codes);

    expect($mail->getSubject())->toBe('Reports waiting for approval: 23')
        ->and($codes[0])->toBe(array_map(fn (int $day): string => sprintf('B%02d', $day), range(23, 4)))
        ->and($mail->getHtmlBody())->toContain('November 2026', 'And 3 more.', e(route('reports.index', ['filter' => ['approval' => 'waiting'], 'sort' => 'submitted_at'])));
});

test('a short summary mentions no further reports, in indonesian', function () {
    User::factory()->approver()->create();
    MonthlyReport::factory()->submitted()->create();

    sendApprovalSummary();

    $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();

    expect($mail->getSubject())->toBe('Laporan menunggu persetujuan: 1')
        ->and($mail->getHtmlBody())->not->toContain('lainnya');
});

test('the summary is sent at seven in the morning in jakarta', function () {
    $event = collect(app(Schedule::class)->events())
        ->sole(fn (Event $event): bool => str_contains((string) $event->command, 'reports:send-approval-summary'));

    $this->travelTo('2026-12-24 00:00:00');
    expect($event->isDue(app()))->toBeTrue();

    $this->travelTo('2026-12-24 07:00:00');
    expect($event->isDue(app()))->toBeFalse();
});

test('the summary shows what is waiting when it is sent, not when it was queued', function () {
    config(['queue.default' => 'database']);
    User::factory()->approver()->create();
    [$takenBack, $deleted, $approved, $waiting] = MonthlyReport::factory()->submitted()->count(4)->create();

    sendApprovalSummary();

    $takenBack->forceFill(['status' => ReportStatus::Draft, 'submitted_at' => null])->save();
    $deleted->delete();
    $approved->forceFill(['status' => ReportStatus::Approved])->save();
    $this->artisan('queue:work', ['--stop-when-empty' => true]);

    $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();

    expect($mail->getSubject())->toBe('Laporan menunggu persetujuan: 1')
        ->and($mail->getHtmlBody())->toContain($waiting->branch->code)
        ->not->toContain($takenBack->branch->code, 'lainnya');
});

test('a queued summary is not sent when nothing is waiting anymore', function () {
    config(['queue.default' => 'database']);
    User::factory()->approver()->create();
    $report = MonthlyReport::factory()->submitted()->create();

    sendApprovalSummary();
    $report->delete();
    $this->artisan('queue:work', ['--stop-when-empty' => true]);

    expect(Mail::mailer('array')->getSymfonyTransport()->messages())->toBeEmpty()
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});
