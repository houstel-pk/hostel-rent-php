<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

use InvalidArgumentException;

/**
 * Splits a shared bill (electricity, gas, internet) between rooms or people.
 *
 * Each share is an array with optional keys: `name`, `people` (default 1), `days` (for SplitMode::Days),
 * `units` (sub-meter units, for SplitMode::Units). In Units mode, a main meter reading above the sub-meters
 * added together is common use and is shared by headcount.
 */
final class BillSplitter
{
    /**
     * @param  list<array{name?: string, people?: int, days?: int|float, units?: int|float}>  $shares
     * @return array{total: int, common_units: int|float, rate_per_unit: float|null, shares: list<array{name: string, amount: int, per_person: int}>}
     */
    public static function split(int $total, array $shares, SplitMode $mode = SplitMode::Equal, int|float|null $meterUnits = null): array
    {
        if ($shares === []) {
            throw new InvalidArgumentException('Give at least one share.');
        }
        $people = array_map(static function (array $s): int {
            $p = $s['people'] ?? 1;
            if (! is_int($p) || $p < 1) {
                throw new InvalidArgumentException('people must be a whole number of 1 or more.');
            }

            return $p;
        }, $shares);

        $common = 0;
        $rate = null;
        $weights = match ($mode) {
            SplitMode::Equal => $people,
            SplitMode::Days => array_map(static fn (array $s, int $p) => self::need($s, 'days') * $p, $shares, $people),
            SplitMode::Units => (function () use ($shares, $people, $meterUnits, $total, &$common, &$rate) {
                $units = array_map(static fn (array $s) => self::need($s, 'units'), $shares);
                $sub = array_sum($units);
                $main = $meterUnits ?? $sub;
                if ($main < $sub) {
                    throw new InvalidArgumentException('The main meter reads less than the sub-meters added together; check the readings.');
                }
                if ($main <= 0) {
                    throw new InvalidArgumentException('No units were used.');
                }
                $common = $main - $sub;
                $rate = $total / $main;
                $headcount = array_sum($people);

                return array_map(static fn ($u, $p) => $u + $common * $p / $headcount, $units, $people);
            })(),
        };

        $amounts = Allocator::allocate($total, $weights);
        $out = [];
        foreach ($shares as $i => $s) {
            $out[] = [
                'name' => (string) ($s['name'] ?? 'Share '.($i + 1)),
                'amount' => $amounts[$i],
                'per_person' => (int) round($amounts[$i] / $people[$i]),
            ];
        }

        return ['total' => $total, 'common_units' => $common, 'rate_per_unit' => $rate, 'shares' => $out];
    }

    private static function need(array $share, string $key): int|float
    {
        $v = $share[$key] ?? null;
        if (! is_int($v) && ! is_float($v) || $v < 0) {
            throw new InvalidArgumentException("Each share needs `{$key}` of zero or more.");
        }

        return $v;
    }
}
