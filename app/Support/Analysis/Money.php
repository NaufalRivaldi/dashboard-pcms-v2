<?php

namespace App\Support\Analysis;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class Money
{
    /**
     * Read a sum from the database. SQLite returns a float, Postgres a text.
     */
    public static function fromSum(float|int|string|null $sum): BigDecimal
    {
        return is_float($sum)
            ? BigDecimal::of(number_format($sum, 2, '.', ''))
            : BigDecimal::of($sum ?? 0)->toScale(2, RoundingMode::HalfUp);
    }
}
