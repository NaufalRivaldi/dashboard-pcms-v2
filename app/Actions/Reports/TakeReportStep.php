<?php

namespace App\Actions\Reports;

use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use App\Enums\ReportStep;
use App\Enums\UserRole;
use App\Models\MonthlyReport;
use App\Models\ReportPart;
use App\Models\User;
use App\Notifications\ReportStepTaken;
use App\Support\Reports\PartData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Moves a report to its next status and adds the step to its history.
 */
class TakeReportStep
{
    public function __construct(private readonly StoreReportPart $storeReportPart) {}

    /**
     * @param  int|null  $lastEventId  The newest history entry the user has seen.
     * @param  list<ReportPartType>  $confirmedZero  Missing parts of which the user says that there were none.
     * @return bool False when the report has moved on since the user looked at it.
     *
     * @throws ValidationException When a report with missing parts is submitted.
     */
    public function handle(
        MonthlyReport $report,
        ReportStep $step,
        User $user,
        ?int $lastEventId,
        ?string $note = null,
        array $confirmedZero = [],
    ): bool {
        return DB::transaction(function () use ($report, $step, $user, $lastEventId, $note, $confirmedZero): bool {
            $report = MonthlyReport::query()->lockForUpdate()->findOrFail($report->id);

            if ($report->status !== $step->startsAt() || $report->lastEventId() !== $lastEventId) {
                return false;
            }

            if ($step === ReportStep::Submit) {
                $this->completeParts($report, $user, $confirmedZero);
            }

            $note = $step->needsNote() ? $note : null;
            $recipients = $step->informsBranch() ? $this->recipients($report, $user) : [];

            $report->forceFill($this->statusAfter($step, $user))->save();
            $report->events()->create(['step' => $step, 'user_id' => $user->id, 'note' => $note]);

            Notification::send($recipients, new ReportStepTaken($report, $step, $user, $note));

            return true;
        });
    }

    /**
     * @param  list<ReportPartType>  $confirmedZero
     */
    private function completeParts(MonthlyReport $report, User $user, array $confirmedZero): void
    {
        $provided = $report->parts()->get()->map(fn (ReportPart $part): ReportPartType => $part->type)->all();
        $isMissing = fn (ReportPartType $type): bool => ! in_array($type, $provided, true);

        $confirmable = array_filter(ReportPartType::confirmableAsZero(), $isMissing);
        $required = array_filter(ReportPartType::cases(), fn (ReportPartType $type): bool => ! $type->canBeConfirmedAsZero() && $isMissing($type));
        $unconfirmed = array_filter($confirmable, fn (ReportPartType $type): bool => ! in_array($type, $confirmedZero, true));

        if ($required !== []) {
            throw ValidationException::withMessages([
                'parts' => __('Fill these parts first: :parts.', ['parts' => $this->names($required)]),
            ]);
        }

        if ($unconfirmed !== []) {
            throw ValidationException::withMessages([
                'confirmed_zero' => __('Confirm that these are zero: :parts.', ['parts' => $this->names($unconfirmed)]),
            ]);
        }

        foreach ($confirmable as $type) {
            $this->storeReportPart->handle($report, $type, ReportPartSource::ConfirmedZero, $user, new PartData);
        }
    }

    /**
     * @param  array<int, ReportPartType>  $types
     */
    private function names(array $types): string
    {
        return implode(', ', array_map(fn (ReportPartType $type): string => $type->label(), $types));
    }

    /**
     * The submitter, or the users of the branch when the submitter has nothing to do with it anymore.
     *
     * @return Collection<int, User>
     */
    private function recipients(MonthlyReport $report, User $actor): Collection
    {
        $submitter = $report->submitter;

        $recipients = $submitter?->is_active && $submitter->can('view', $report)
            ? new Collection([$submitter])
            : $report->branch->users()->where('role', UserRole::BranchUser)->where('is_active', true)->get();

        return $recipients->reject(fn (User $recipient): bool => $recipient->is($actor));
    }

    /**
     * @return array<string, mixed>
     */
    private function statusAfter(ReportStep $step, User $user): array
    {
        $status = $step->endsAt();

        return ['status' => $status, ...match ($status) {
            ReportStatus::Submitted => ['submitted_by' => $user->id, 'submitted_at' => now()],
            ReportStatus::Approved => ['approved_by' => $user->id, 'approved_at' => now()],
            ReportStatus::Draft => ['submitted_by' => null, 'submitted_at' => null, 'approved_by' => null, 'approved_at' => null],
        }];
    }
}
