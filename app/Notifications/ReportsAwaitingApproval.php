<?php

namespace App\Notifications;

use App\Enums\ReportStatus;
use App\Models\MonthlyReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminds an approver of the reports that wait for a decision.
 */
class ReportsAwaitingApproval extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  Collection<int, MonthlyReport>  $reports  The reports to name, with their branch.
     * @param  int  $total  All waiting reports.
     */
    public function __construct(
        private readonly Collection $reports,
        private readonly int $total,
    ) {}

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $title = __('Reports waiting for approval');

        return (new MailMessage)
            ->subject("{$title}: {$this->total}")
            ->markdown('mail.reports-awaiting-approval', [
                'title' => $title,
                'reports' => $this->reports,
                'remaining' => $this->total - $this->reports->count(),
                'timezone' => config()->string('reports.timezone'),
                'url' => route('reports.index', ['filter' => ['status' => ReportStatus::Submitted->value]]),
            ]);
    }
}
