<?php

namespace App\Console\Commands;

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
    public function handle(): int
    {
        $total = MonthlyReport::query()->awaitingApproval()->count();

        if ($total === 0) {
            $this->info('No reports are waiting.');

            return self::SUCCESS;
        }

        $approvers = User::query()->where('role', UserRole::Approver)->where('is_active', true)->get();

        Notification::send($approvers, new ReportsAwaitingApproval);

        $this->info("Waiting reports: {$total}. Approvers informed: {$approvers->count()}.");

        return self::SUCCESS;
    }
}
