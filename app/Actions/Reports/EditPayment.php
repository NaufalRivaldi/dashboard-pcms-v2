<?php

namespace App\Actions\Reports;

use App\Enums\ReportPartType;
use App\Models\ReportPayment;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Changes a single uploaded payment, and records that the numbers no longer equal the file.
 */
class EditPayment
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ReportPayment $payment, array $attributes, User $user): void
    {
        $this->edit($payment, $user, function (ReportPayment $payment) use ($attributes): bool {
            $payment->update($attributes);

            return $payment->wasChanged();
        });
    }

    public function delete(ReportPayment $payment, User $user): void
    {
        $this->edit($payment, $user, fn (ReportPayment $payment): bool => (bool) $payment->delete());
    }

    /**
     * @param  Closure(ReportPayment): bool  $change  Tells whether it changed anything.
     */
    private function edit(ReportPayment $payment, User $user, Closure $change): void
    {
        DB::transaction(function () use ($payment, $user, $change): void {
            $report = $payment->report->lockDraft();

            if (! $change($report->payments()->findOrFail($payment->id))) {
                return;
            }

            $report->recalculateRevenue();
            $report->parts()->where('type', ReportPartType::Payments)->update([
                'edited_by' => $user->id,
                'edited_at' => now(),
            ]);
        });
    }
}
