<?php

namespace App\Console\Commands;

use App\Support\OldData\ImportOldData;
use App\Support\OldData\NewDatabase;
use App\Support\OldData\OldDataException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('old-data:import
    {--check : Do everything and write the report, but keep nothing}
    {--replace : Remove an earlier import first}')]
#[Description('Copy the data of the old app and prove that every report is the same')]
class ImportOldDataCommand extends Command
{
    private const string REPORT = 'old-data-report.md';

    public function handle(ImportOldData $import, NewDatabase $new): int
    {
        $isCheck = (bool) $this->option('check');
        $replaces = (bool) $this->option('replace');
        $disk = Storage::disk('local');
        $disk->delete(self::REPORT);

        try {
            if ($replaces && ! $isCheck) {
                $new->ensureNobodyWorkedOnReports();

                if (! $this->confirmsReplacing($new)) {
                    return self::FAILURE;
                }
            }

            $report = $import->handle($isCheck, $replaces);
        } catch (OldDataException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Year', 'Figure', 'Old', 'New'], $report->totals());
        $this->components->info('Every report is the same as in the old app.');

        if ($disk->put(self::REPORT, $report->toMarkdown())) {
            $this->line('Read what was copied, left out and changed: '.$disk->path(self::REPORT));
        } else {
            $this->components->warn('The report could not be saved, so read it here:');
            $this->line($report->toMarkdown());
        }

        if ($isCheck) {
            $this->components->warn('This was a check. Nothing was kept.');
        }

        return self::SUCCESS;
    }

    private function confirmsReplacing(NewDatabase $new): bool
    {
        $found = collect($new->peopleAndReports())
            ->map(fn (int $count, string $record): string => $count.' '.Str::plural($record, $count))
            ->join(', ', ' and ');

        return $this->confirm("Remove {$found}, with every change made since the last import, and copy them again?");
    }
}
