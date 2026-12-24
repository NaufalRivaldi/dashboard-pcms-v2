<?php

namespace App\Notifications;

use App\Enums\ReportStatus;
use App\Models\MonthlyReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminds an approver of the reports that wait for a decision.
 *
 * The reports are read when the email is sent, because they can change while it is in the queue.
 */
class ReportsAwaitingApproval extends Notification implements ShouldQueue
{
    use Queueable;

    private const int LISTED_REPORTS = 20;

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function shouldSend(): bool
    {
        return MonthlyReport::query()->awaitingApproval()->exists();
    }

    public function toMail(): MailMessage
    {
        $waiting = MonthlyReport::query()->awaitingApproval();
        $total = $waiting->count();
        $reports = $waiting->with('branch')->orderBy('submitted_at')->orderBy('id')->limit(self::LISTED_REPORTS)->get();
        $title = __('Reports waiting for approval');

        return (new MailMessage)
            ->subject("{$title}: {$total}")
            ->markdown('mail.reports-awaiting-approval', [
                'title' => $title,
                'reports' => $reports,
                'remaining' => $total - $reports->count(),
                'timezone' => config()->string('reports.timezone'),
                'url' => route('reports.index', ['filter' => ['status' => ReportStatus::Submitted->value]]),
            ]);
    }
}
