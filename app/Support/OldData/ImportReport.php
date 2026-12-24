<?php

namespace App\Support\OldData;

/**
 * What an import copied, left out and changed. Never holds names of payers, email addresses or passwords.
 */
final class ImportReport
{
    /** @var array<string, list<string>> */
    private array $lists = [];

    /** @var array<string, int> */
    private array $counts = [];

    /** @var list<array{year: string, figure: string, old: string, new: string}> */
    private array $totals = [];

    private int $comparedReports = 0;

    public function __construct(private readonly bool $isCheck = false) {}

    public function list(string $heading, string $record): void
    {
        $this->lists[$heading][] = $record;
    }

    public function count(string $heading, int $count): void
    {
        $this->counts[$heading] = $count;
    }

    /**
     * @param  list<array{year: string, figure: string, old: string, new: string}>  $totals
     */
    public function proven(int $comparedReports, array $totals): void
    {
        $this->comparedReports = $comparedReports;
        $this->totals = $totals;
    }

    /**
     * @return list<array{year: string, figure: string, old: string, new: string}>
     */
    public function totals(): array
    {
        return $this->totals;
    }

    public function toMarkdown(): string
    {
        $time = now(config()->string('reports.timezone'))->format('Y-m-d H:i');
        $lines = ['# Import of the old data', '', $this->isCheck ? "This was a check at {$time}. Nothing was kept." : "Imported at {$time}.", ''];

        if (config('reports.old_data_password') === 'password') {
            array_push($lines, '**Warning:** everyone starts with the password "password", which is among the first guesses of an attacker. '
                .'Set OLD_DATA_PASSWORD before importing into a site that is open to the internet.', '');
        }

        array_push(
            $lines,
            "Every report is the same as in the old app. Compared: {$this->comparedReports}, with their figures, students per subject "
                .'and education level, people and times. Drafts are not part of this comparison.',
            '',
        );

        foreach ($this->counts as $heading => $count) {
            $lines[] = "- {$heading}: {$count}";
        }

        array_push($lines, '', '## Totals per year', '', '| Year | Figure | Old | New |', '| --- | --- | ---: | ---: |');

        foreach ($this->totals as ['year' => $year, 'figure' => $figure, 'old' => $old, 'new' => $new]) {
            $lines[] = "| {$year} | {$figure} | {$old} | {$new} |";
        }

        foreach ($this->lists as $heading => $records) {
            array_push($lines, '', "## {$heading}: ".count($records), '', ...array_map(fn (string $record): string => "- {$record}", $records));
        }

        return implode("\n", $lines)."\n";
    }
}
