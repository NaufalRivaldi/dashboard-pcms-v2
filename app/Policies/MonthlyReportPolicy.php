<?php

namespace App\Policies;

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
        return $this->update($user, $report);
    }

    private function entersNumbersFor(User $user, MonthlyReport $report): bool
    {
        return $user->isAdmin()
            || ($user->role === UserRole::BranchUser && $user->branch_id === $report->branch_id);
    }
}
