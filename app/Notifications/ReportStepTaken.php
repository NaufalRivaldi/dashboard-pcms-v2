<?php

namespace App\Notifications;

use App\Enums\ReportStatus;
use App\Enums\ReportStep;
use App\Models\MonthlyReport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\HtmlString;

/**
 * Tells a branch that its report was approved, returned or reopened.
 */
#[DeleteWhenMissingModels]
class ReportStepTaken extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly MonthlyReport $report,
        private readonly ReportStep $step,
        private readonly User $actor,
        private readonly ?string $note = null,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $month = $this->report->period->translatedFormat('F Y');
        $title = rtrim($this->step->confirmation(), '.');

        return (new MailMessage)
            ->subject("{$title}: {$this->report->branch->code}, {$month}")
            ->markdown('mail.report-step', [
                'title' => $title,
                'branch' => $this->report->branch,
                'month' => $month,
                'actor' => $this->actor->name,
                'note' => $this->note === null ? null : $this->asTyped($this->note),
                'isDraft' => $this->step->endsAt() === ReportStatus::Draft,
                'url' => route('reports.show', $this->report),
            ]);
    }

    /**
     * Markdown skips an HTML block without blank lines, and every line here holds a <br>, so nothing in the note becomes formatting or a link.
     */
    private function asTyped(string $note): HtmlString
    {
        return new HtmlString('<div>'.preg_replace('/\R/u', "<br>\n", e($note)).'</div>');
    }
}
