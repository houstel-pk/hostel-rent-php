<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

use DateTimeInterface;
use InvalidArgumentException;

/** A late fee with grace days: one flat fee, a fee per late day, or a percent of the amount, with an optional cap. */
final class LateFee
{
    public const FLAT = 'flat';

    public const PER_DAY = 'per_day';

    public const PERCENT = 'percent';

    /** @return array{days_late: int, chargeable_days: int, fee: int, total_due: int} */
    public static function calculate(
        int|float $amount,
        DateTimeInterface|string $dueDate,
        DateTimeInterface|string $paidDate,
        string $rule,
        int|float $value,
        int $graceDays = 0,
        int|float|null $cap = null,
    ): array {
        if (! in_array($rule, [self::FLAT, self::PER_DAY, self::PERCENT], true)) {
            throw new InvalidArgumentException('The rule must be flat, per_day or percent.');
        }
        if ($amount < 0 || $value < 0 || $graceDays < 0 || ($cap !== null && $cap < 0)) {
            throw new InvalidArgumentException('Amounts, fees, caps and grace days cannot be negative.');
        }
        $daysLate = max(0, Dates::daysBetween(Dates::day($dueDate), Dates::day($paidDate)));
        $chargeable = max(0, $daysLate - $graceDays);
        $fee = $chargeable === 0 ? 0 : match ($rule) {
            self::FLAT => $value,
            self::PER_DAY => $value * $chargeable,
            self::PERCENT => $amount * $value / 100,
        };
        if ($cap !== null) {
            $fee = min($fee, $cap);
        }
        $fee = (int) round($fee);

        return ['days_late' => $daysLate, 'chargeable_days' => $chargeable, 'fee' => $fee, 'total_due' => (int) round($amount) + $fee];
    }
}
