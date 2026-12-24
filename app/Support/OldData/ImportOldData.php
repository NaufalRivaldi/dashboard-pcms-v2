<?php

namespace App\Support\OldData;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Copies everything from the old app, or nothing when something is wrong.
 */
final readonly class ImportOldData
{
    public function __construct(
        private NewDatabase $new,
        private PeopleAndBranches $peopleAndBranches,
        private MonthlyTotals $monthlyTotals,
        private UnfinishedMonths $unfinishedMonths,
        private OldDataComparison $comparison,
    ) {}

    /**
     * @param  bool  $isCheck  Do everything, but keep nothing.
     * @param  bool  $replaces  Remove an earlier import first.
     */
    public function handle(bool $isCheck = false, bool $replaces = false): ImportReport
    {
        $old = OldDatabase::open();
        $report = new ImportReport($isCheck);

        DB::beginTransaction();

        try {
            if ($replaces) {
                $this->new->lockReports();
                $this->new->ensureNobodyWorkedOnReports();
                $this->new->empty();
            }

            $this->new->ensureEmpty();

            $subjectIds = $this->peopleAndBranches->import($old, $report);
            $rows = ReportRows::for($old, $subjectIds);
            $this->monthlyTotals->import($old, $report, $rows);
            $this->unfinishedMonths->import($old, $report, $rows);
            $this->comparison->compare($old, $report);

            $isCheck ? DB::rollBack() : DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        return $report;
    }
}
