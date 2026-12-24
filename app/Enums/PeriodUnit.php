<?php

namespace App\Enums;

enum PeriodUnit: string
{
    case Month = 'month';
    case Year = 'year';

    /**
     * How a period of this unit is written, in the address as well as in the figures.
     */
    public function format(): string
    {
        return match ($this) {
            self::Month => 'Y-m',
            self::Year => 'Y',
        };
    }

    public function months(): int
    {
        return match ($this) {
            self::Month => 1,
            self::Year => 12,
        };
    }
}
