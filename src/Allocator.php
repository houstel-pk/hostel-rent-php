<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

use InvalidArgumentException;

/**
 * Splits a whole amount into whole parts by weight, using the largest remainder method,
 * so the parts always add up to exactly the total.
 */
final class Allocator
{
    /**
     * @param  array<array-key, int|float>  $weights
     * @return array<array-key, int> parts, keyed like $weights
     */
    public static function allocate(int $total, array $weights): array
    {
        if ($total < 0) {
            throw new InvalidArgumentException('The total cannot be negative.');
        }
        if ($weights === []) {
            throw new InvalidArgumentException('Give at least one weight.');
        }
        foreach ($weights as $key => $w) {
            if (! is_int($w) && ! is_float($w) || $w < 0 || ! is_finite((float) $w)) {
                throw new InvalidArgumentException("Weight [{$key}] must be a number of zero or more.");
            }
        }
        $sum = array_sum($weights);
        if ($sum <= 0) {
            throw new InvalidArgumentException('At least one weight must be above zero.');
        }

        $parts = [];
        $fractions = [];
        $position = 0;
        foreach ($weights as $key => $w) {
            $exact = $total * $w / $sum;
            $parts[$key] = (int) floor($exact);
            $fractions[] = [$key, $exact - floor($exact), $position++];
        }

        // Largest fraction first; ties go to the earlier entry so results are stable.
        usort($fractions, fn ($a, $b) => [$b[1], $a[2]] <=> [$a[1], $b[2]]);
        $left = $total - array_sum($parts);
        for ($i = 0; $left > 0; $i++, $left--) {
            $parts[$fractions[$i % count($fractions)][0]]++;
        }

        return $parts;
    }
}
