<?php

namespace App\Support\Dashboard;

use App\Enums\ReportStatus;
use App\Enums\ReportStep;
use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\Reports\MissingReports;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The reports that wait for something this user can do or should know about.
 *
 * @phpstan-type AwaitingApproval array{
 *     total: int,
 *     reports: list<array{id: int, period: string, branch: array<string, mixed>, submitted_at: mixed}>,
 * }
 * @phpstan-type NotSubmitted array{
 *     total: int,
 *     branches: list<array{id: int, code: string, name: string, state: string, report_id: int|null}>,
 * }
 * @phpstan-type OwnReport array{
 *     id: int|null, period: string, status: ReportStatus|null, sent_back: array{step: ReportStep, note: string|null}|null,
 * }
 */
final readonly class ToDo
{
    private const int MAX_ITEMS = 5;

    public function __construct(private User $user, private CarbonImmutable $month) {}

    /**
     * Null means that this list is not for this user.
     *
     * @return array{awaiting_approval: AwaitingApproval|null, not_submitted: NotSubmitted|null, own_reports: list<OwnReport>|null}
     */
    public function toArray(): array
    {
        $isBranchUser = $this->user->role === UserRole::BranchUser;

        return [
            'awaiting_approval' => $this->seesAllBranches() ? $this->awaitingApproval() : null,
            'not_submitted' => $isBranchUser ? null : $this->notSubmitted(),
            'own_reports' => $isBranchUser ? $this->ownReports() : null,
        ];
    }

    private function seesAllBranches(): bool
    {
        return $this->user->can('view-missing-reports');
    }

    /**
     * @return AwaitingApproval
     */
    private function awaitingApproval(): array
    {
        $waiting = MonthlyReport::query()->awaitingApproval();

        return [
            'total' => $waiting->count(),
            'reports' => array_values($waiting
                ->with('branch:id,code,name')
                ->orderBy('submitted_at')
                ->orderBy('id')
                ->limit(self::MAX_ITEMS)
                ->get()
                ->map(fn (MonthlyReport $report): array => [
                    'id' => $report->id,
                    'period' => $report->period->toDateString(),
                    'branch' => $report->branch->only(['code', 'name']),
                    'submitted_at' => $report->submitted_at,
                ])
                ->all()),
        ];
    }

    /**
     * Owners get the whole list, because they have no page with the rest of it.
     *
     * @return NotSubmitted
     */
    private function notSubmitted(): array
    {
        $missing = MissingReports::in($this->month)->visibleTo($this->user);

        return [
            'total' => $missing->count(),
            'branches' => array_values($missing
                ->orderBy('code')
                ->when($this->seesAllBranches(), fn (Builder $query) => $query->limit(self::MAX_ITEMS))
                ->get()
                ->map(fn (Branch $branch): array => [
                    'id' => $branch->id,
                    'code' => $branch->code,
                    'name' => $branch->name,
                    'state' => $branch->getAttribute('state'),
                    'report_id' => $branch->getAttribute('report_id'),
                ])
                ->all()),
        ];
    }

    /**
     * The report of the month, followed by all other drafts, so that a returned report of an older month is not forgotten.
     *
     * @return list<OwnReport>
     */
    private function ownReports(): array
    {
        if ($this->user->branch?->is_active !== true) {
            return [];
        }

        $month = $this->month->toDateString();
        $reports = MonthlyReport::query()
            ->where('branch_id', $this->user->branch_id)
            ->where(fn (Builder $query) => $query->where('period', $month)->orWhere('status', ReportStatus::Draft))
            ->with('latestEvent')
            ->orderByDesc('period')
            ->get();
        [$ofMonth, $drafts] = $reports->partition(fn (MonthlyReport $report): bool => $report->period->toDateString() === $month);

        return [
            $ofMonth->isEmpty()
                ? ['id' => null, 'period' => $month, 'status' => null, 'sent_back' => null]
                : $this->ownReport($ofMonth->firstOrFail()),
            ...array_values($drafts->map($this->ownReport(...))->all()),
        ];
    }

    /**
     * @return OwnReport
     */
    private function ownReport(MonthlyReport $report): array
    {
        $event = $report->latestEvent;
        $isSentBack = $report->isDraft() && in_array($event?->step, [ReportStep::Return, ReportStep::Reopen], true);

        return [
            'id' => $report->id,
            'period' => $report->period->toDateString(),
            'status' => $report->status,
            'sent_back' => $event !== null && $isSentBack ? ['step' => $event->step, 'note' => $event->note] : null,
        ];
    }
}
