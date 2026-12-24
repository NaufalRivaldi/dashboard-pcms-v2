<?php

namespace App\Support\Reports;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * What branches pay to the franchise.
 */
final class Royalty
{
    public static function of(BigDecimal|string $revenue): string
    {
        return (string) BigDecimal::of($revenue)
            ->multipliedBy(config()->string('reports.royalty_rate'))
            ->toScale(2, RoundingMode::HalfUp);
    }
}
