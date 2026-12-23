<?php

namespace App\Support\Reports;

/**
 * The new content of one part of a report.
 */
final readonly class PartData
{
    /**
     * @param  list<array<string, mixed>>  $rows  Payments, or the students per subject or education level.
     * @param  int  $count  The total number of students. Not used for payments.
     * @param  array{registration_revenue: string, course_revenue: string}|null  $revenue  Only for payments without rows.
     */
    public function __construct(
        public array $rows = [],
        public int $count = 0,
        public ?array $revenue = null,
        public ?string $filename = null,
    ) {}
}
