<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

use InvalidArgumentException;

/** What is left of a security deposit at check-out. */
final class DepositSettlement
{
    /**
     * @param  array<string, int|float>  $deductions  e.g. ['unpaid_rent' => 5000, 'damages' => 1200]
     * @return array{deposit: int, deductions: int, refund: int, still_owed: int, lines: array<string, int>}
     */
    public static function settle(int|float $deposit, array $deductions = []): array
    {
        if ($deposit < 0) {
            throw new InvalidArgumentException('The deposit cannot be negative.');
        }
        $lines = [];
        foreach ($deductions as $label => $v) {
            if (! is_int($v) && ! is_float($v) || $v < 0) {
                throw new InvalidArgumentException("Deduction [{$label}] must be zero or more.");
            }
            $lines[$label] = (int) round($v);
        }
        $total = array_sum($lines);
        $balance = (int) round($deposit) - $total;

        return [
            'deposit' => (int) round($deposit),
            'deductions' => $total,
            'refund' => max($balance, 0),
            'still_owed' => max(-$balance, 0),
            'lines' => $lines,
        ];
    }
}
