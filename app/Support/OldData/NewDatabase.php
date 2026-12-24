<?php

namespace App\Support\OldData;

use App\Enums\ReportPartSource;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Writes the copied rows, and guards what is already in the app.
 */
final class NewDatabase
{
    private const int ROWS_PER_INSERT = 1000;

    /** In the order in which they can be emptied. Everything that belongs to a report or a user goes with it. */
    private const array TABLES = ['monthly_reports', 'subjects', 'education_levels', 'branches', 'users', 'regions', 'sub_regions'];

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::ROWS_PER_INSERT) as $chunk) {
            try {
                DB::table($table)->insert($chunk);
            } catch (QueryException $exception) {
                // The original message holds the rows themselves, with names and email addresses.
                throw new OldDataException("Rows for {$table} could not be saved (database error {$exception->getCode()}).");
            }
        }
    }

    /**
     * Postgres does not notice numbers that were copied, and would hand them out again.
     */
    public function continueNumbering(string ...$tables): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($tables as $table) {
            // Numbering is not part of a transaction, so it may only go up.
            DB::statement(
                "select setval(pg_get_serial_sequence(?, 'id'), greatest(nextval(pg_get_serial_sequence(?, 'id')), (select coalesce(max(id), 1) from {$table})))",
                [$table, $table],
            );
        }
    }

    /**
     * @return array{user: int, branch: int, report: int}
     */
    public function peopleAndReports(): array
    {
        return [
            'user' => DB::table('users')->count(),
            'branch' => DB::table('branches')->count(),
            'report' => DB::table('monthly_reports')->count(),
        ];
    }

    public function ensureEmpty(): void
    {
        $found = [];

        foreach (self::TABLES as $table) {
            $count = DB::table($table)->count();

            if ($count > 0) {
                $found[] = "{$count} in {$table}";
            }
        }

        if ($found !== []) {
            throw new OldDataException('The app is not empty: '.implode(', ', $found).'. Use --replace to replace an earlier import.');
        }
    }

    /**
     * Nobody can work on reports between the check and the removal.
     */
    public function lockReports(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('lock table monthly_reports, report_parts, report_events in share row exclusive mode');
        }
    }

    public function ensureNobodyWorkedOnReports(): void
    {
        $hasWork = DB::table('report_events')->exists()
            || DB::table('report_parts')->where('source', '<>', ReportPartSource::Migrated->value)->orWhereNotNull('edited_at')->exists()
            || DB::table('monthly_reports')->whereNotIn('id', DB::table('report_parts')->select('monthly_report_id'))->exists();

        if ($hasWork) {
            throw new OldDataException('Someone has worked on reports in the new app, so nothing is replaced.');
        }
    }

    public function empty(): void
    {
        DB::table('users')->update(['branch_id' => null]);

        foreach (['sessions', 'password_reset_tokens', ...self::TABLES] as $table) {
            DB::table($table)->delete();
        }
    }
}
