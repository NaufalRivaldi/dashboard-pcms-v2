<?php

namespace App\Support\Reports\Parsers;

use App\Models\MonthlyReport;
use App\Support\Reports\ParsedFile;
use Illuminate\Support\Str;

/**
 * Checks every line of one kind of file, so that a branch can correct all mistakes at once.
 */
abstract class PartParser
{
    /** Messages repeat values from the file, which can be of any length. */
    private const int MESSAGE_LENGTH = 300;

    /** @var list<string> */
    private array $errors = [];

    /**
     * @param  array<int, list<string>|null>  $lines  Columns per line number, null for an unreadable line.
     */
    public function parse(array $lines, MonthlyReport $report): ParsedFile
    {
        $this->errors = [];
        $this->start();

        if ($lines === []) {
            $this->addError(__('The file is empty. If the number is really zero, enter it by hand.'));
        }

        foreach ($lines as $line => $columns) {
            if ($columns === null) {
                $this->addLineError($line, __('a quotation mark is missing or in the wrong place.'));

                continue;
            }

            if (count($columns) < $this->minimumColumns()) {
                $this->addLineError($line, __('found :count columns, expected at least :minimum. Columns must be separated by semicolons.', [
                    'count' => count($columns),
                    'minimum' => $this->minimumColumns(),
                ]));

                continue;
            }

            $this->parseLine($line, $columns, $report);
        }

        $this->finish();

        return new ParsedFile($this->rows(), $this->count(), $this->errors);
    }

    /**
     * Forget the previous file.
     */
    abstract protected function start(): void;

    abstract protected function minimumColumns(): int;

    /**
     * @param  list<string>  $columns
     */
    abstract protected function parseLine(int $line, array $columns, MonthlyReport $report): void;

    /**
     * @return list<array<string, mixed>>
     */
    abstract protected function rows(): array;

    abstract protected function count(): int;

    /**
     * Check what only the whole file can show.
     */
    protected function finish(): void {}

    protected function addError(string $message): void
    {
        $this->errors[] = Str::limit($message, self::MESSAGE_LENGTH);
    }

    protected function addLineError(int $line, string $message): void
    {
        $this->addError(__('Line :line: :message', ['line' => $line, 'message' => $message]));
    }
}
