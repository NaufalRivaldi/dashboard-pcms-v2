<?php

namespace App\Console\Commands;

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Notifications\ReportsAwaitingApproval;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

#[Signature('reports:send-approval-summary')]
#[Description('Email approvers the reports that wait for approval')]
class SendApprovalSummary extends Command
{
    private const int LISTED_REPORTS = 20;

    public function handle(): int
    {
        $waiting = MonthlyReport::query()
            ->where('status', ReportStatus::Submitted)
            ->whereRelation('branch', 'is_active', true);

        $total = $waiting->count();

        if ($total === 0) {
            $this->info('No reports are waiting.');

            return self::SUCCESS;
        }

        $approvers = User::query()->where('role', UserRole::Approver)->where('is_active', true)->get();
        $reports = $waiting->with('branch')->orderBy('submitted_at')->orderBy('id')->limit(self::LISTED_REPORTS)->get();

        Notification::send($approvers, new ReportsAwaitingApproval($reports, $total));

        $this->info("Waiting reports: {$total}. Approvers informed: {$approvers->count()}.");

        return self::SUCCESS;
    }
}
