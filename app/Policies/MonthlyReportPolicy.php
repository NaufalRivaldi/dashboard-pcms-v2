<?php

namespace App\Policies;

use App\Enums\ReportStep;
use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;

class MonthlyReportPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MonthlyReport $report): bool
    {
        return Branch::query()->visibleTo($user)->whereKey($report->branch_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin()
            || ($user->role === UserRole::BranchUser && $user->branch?->is_active === true);
    }

    public function update(User $user, MonthlyReport $report): bool
    {
        return $report->isDraft()
            && $report->branch->is_active
            && $this->entersNumbersFor($user, $report);
    }

    public function delete(User $user, MonthlyReport $report): bool
    {
        return $user->isAdmin() || $this->update($user, $report);
    }

    /**
     * Whether this step belongs to the user. The status is checked while the step is taken, when nobody else can change it.
     */
    public function takeStep(User $user, MonthlyReport $report, ReportStep $step): bool
    {
        return $report->branch->is_active && match ($step) {
            ReportStep::Submit => $this->entersNumbersFor($user, $report),
            ReportStep::TakeBack => ! $user->isAdmin() && $this->entersNumbersFor($user, $report),
            ReportStep::Return, ReportStep::Approve, ReportStep::Reopen => $user->isAdmin() || $user->role === UserRole::Approver,
        };
    }

    public function exportPdf(User $user, MonthlyReport $report): bool
    {
        return ! $report->isDraft() && $this->view($user, $report);
    }

    private function entersNumbersFor(User $user, MonthlyReport $report): bool
    {
        return $user->isAdmin()
            || ($user->role === UserRole::BranchUser && $user->branch_id === $report->branch_id);
    }
}
