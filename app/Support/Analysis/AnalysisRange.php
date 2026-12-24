<?php

namespace App\Support\Analysis;

use App\Enums\PeriodUnit;
use App\Support\Reports\ReportMonths;
use Carbon\CarbonImmutable;

/**
 * The months or years that an analysis covers.
 */
final readonly class AnalysisRange
{
    public function __construct(
        public PeriodUnit $unit,
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    public static function lastTwelveMonths(): self
    {
        return new self(PeriodUnit::Month, ReportMonths::latest()->subMonths(11), ReportMonths::latest());
    }

    public function firstMonth(): CarbonImmutable
    {
        return $this->unit === PeriodUnit::Year ? $this->from->startOfYear() : $this->from->startOfMonth();
    }

    public function lastMonth(): CarbonImmutable
    {
        return $this->unit === PeriodUnit::Year ? $this->to->endOfYear()->startOfMonth() : $this->to->startOfMonth();
    }

    /**
     * Every period in the range, oldest first.
     *
     * @return list<string>
     */
    public function periods(): array
    {
        $periods = [];

        for ($month = $this->firstMonth(); $month <= $this->lastMonth(); $month = $month->add($this->unit->value, 1)) {
            $periods[] = $this->periodOf($month);
        }

        return $periods;
    }

    public function periodOf(CarbonImmutable $month): string
    {
        return $month->format($this->unit->format());
    }

    /**
     * How many reports a branch can have in one period of the range. The running year is not over yet.
     */
    public function monthsIn(string $period): int
    {
        $latest = ReportMonths::latest();

        return $this->unit === PeriodUnit::Year && (int) $period === $latest->year
            ? $latest->month
            : $this->unit->months();
    }

    /**
     * The month dates to search for in the database.
     *
     * @return array{string, string}
     */
    public function bounds(): array
    {
        return [$this->firstMonth()->toDateString(), $this->lastMonth()->toDateString()];
    }

    /**
     * @return array{unit: PeriodUnit, from: string, to: string}
     */
    public function state(): array
    {
        return [
            'unit' => $this->unit,
            'from' => $this->periodOf($this->from),
            'to' => $this->periodOf($this->to),
        ];
    }
}
