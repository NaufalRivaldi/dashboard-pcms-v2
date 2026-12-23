<?php

namespace App\Support\Reports;

/**
 * What a file holds, or everything that is wrong with it.
 */
final readonly class ParsedFile
{
    /**
     * @param  list<array<string, mixed>>  $rows  The detail rows to store.
     * @param  int  $count  The number of lines or students, depending on the report.
     * @param  list<string>  $errors
     */
    public function __construct(
        public array $rows,
        public int $count,
        public array $errors,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
