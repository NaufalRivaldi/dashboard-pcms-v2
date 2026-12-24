<?php

namespace App\Support\Dashboard;

use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\Analysis\Money;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use stdClass;

/**
 * How a month differs from the one before. Only branches approved in both months are compared,
 * otherwise a report that is not there yet would look like a drop.
 */
final class MonthlyChange
{
    /**
     * @return array{branches: int, revenue: string|null, active: int}|null Revenue in percent.
     */
    public static function for(User $user, CarbonImmutable $month): ?array
    {
        $reports = MonthlyReport::query()
            ->countedFor($user)
            ->whereIn('period', [$month->subMonth()->toDateString(), $month->toDateString()]);
        $inBothMonths = $reports->clone()->select('branch_id')->groupBy('branch_id')->havingRaw('count(*) = 2');

        $months = $reports->clone()->toBase()
            ->whereIn('branch_id', $inBothMonths)
            ->groupBy('period')
            ->orderBy('period')
            ->selectRaw('count(*) as branches, sum(registration_revenue) as registration, sum(course_revenue) as course, sum(active_students_count) as active')
            ->get();

        if ($months->count() !== 2) {
            return null;
        }

        [$previous, $current] = $months->all();

        return [
            'branches' => (int) $current->branches,
            'revenue' => self::percentage(self::revenue($previous), self::revenue($current)),
            'active' => (int) $current->active - (int) $previous->active,
        ];
    }

    private static function revenue(stdClass $month): BigDecimal
    {
        return Money::fromSum($month->registration)->plus(Money::fromSum($month->course));
    }

    private static function percentage(BigDecimal $previous, BigDecimal $current): ?string
    {
        return $previous->isZero()
            ? null
            : (string) $current->minus($previous)->multipliedBy(100)->dividedBy($previous, 1, RoundingMode::HalfUp);
    }
}
