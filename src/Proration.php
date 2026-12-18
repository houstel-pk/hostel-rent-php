<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

use DateTimeInterface;
use InvalidArgumentException;

/**
 * Rent for part of a month, or for any stay that starts or ends mid-month.
 * Both dates are charged (inclusive). A full calendar month always costs exactly the monthly rent.
 */
final class Proration
{
    /**
     * @return array{days: int, amount: int, months: list<array{month: string, days: int, days_in_month: int, full: bool, amount: int}>}
     */
    public static function rent(
        int|float $monthlyRent,
        DateTimeInterface|string $from,
        DateTimeInterface|string $to,
        ProrationMethod $method = ProrationMethod::ActualDays,
    ): array {
        if ($monthlyRent < 0) {
            throw new InvalidArgumentException('Monthly rent cannot be negative.');
        }
        $start = Dates::day($from);
        $end = Dates::day($to);
        if ($end < $start) {
            throw new InvalidArgumentException('The last day must be on or after the first day.');
        }

        $months = [];
        $exact = [];
        for ($cursor = $start; $cursor <= $end;) {
            $dim = (int) $cursor->format('t');
            $monthEnd = $cursor->modify('last day of this month');
            $segEnd = $monthEnd < $end ? $monthEnd : $end;
            $days = Dates::daysBetween($cursor, $segEnd) + 1;
            $full = $days === $dim;
            $exact[] = $full ? $monthlyRent : $monthlyRent * $days / ($method === ProrationMethod::ActualDays ? $dim : 30);
            $months[] = ['month' => $cursor->format('Y-m'), 'days' => $days, 'days_in_month' => $dim, 'full' => $full, 'amount' => 0];
            $cursor = $segEnd->modify('+1 day');
        }

        $amount = (int) round(array_sum($exact));
        $parts = $amount > 0 ? Allocator::allocate($amount, $exact) : array_fill(0, count($exact), 0);
        foreach ($parts as $i => $part) {
            $months[$i]['amount'] = $part;
        }

        return ['days' => array_sum(array_column($months, 'days')), 'amount' => $amount, 'months' => $months];
    }
}
