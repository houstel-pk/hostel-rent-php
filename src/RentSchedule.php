<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Monthly due dates that keep their day of the month.
 *
 * A resident who joins on 31 January should be due on 28 (or 29) February, then 31 March again,
 * not drift to the 28th for ever. Plain `+1 month` gets this wrong (31 Jan + 1 month = 3 March).
 */
final class RentSchedule
{
    /**
     * @return list<string> 'Y-m-d' due dates, starting with the first one on or after $from
     */
    public static function dueDates(int $rentDay, DateTimeInterface|string $from, int $count): array
    {
        if ($rentDay < 1 || $rentDay > 31) {
            throw new InvalidArgumentException('The rent day must be between 1 and 31.');
        }
        if ($count < 0) {
            throw new InvalidArgumentException('Count cannot be negative.');
        }
        $start = Dates::day($from);
        $year = (int) $start->format('Y');
        $month = (int) $start->format('n');
        $dates = [];
        while (count($dates) < $count) {
            $due = self::onDay($year, $month, $rentDay);
            if ($due >= $start) {
                $dates[] = $due->format('Y-m-d');
            }
            if (++$month > 12) {
                $month = 1;
                $year++;
            }
        }

        return $dates;
    }

    /** The billing period that starts on a due date: from the due date to the day before the next one. */
    public static function periodStarting(int $rentDay, DateTimeInterface|string $dueDate): array
    {
        [$due, $next] = self::dueDates($rentDay, $dueDate, 2);
        $end = Dates::day($next)->modify('-1 day');

        return ['from' => $due, 'to' => $end->format('Y-m-d')];
    }

    private static function onDay(int $year, int $month, int $day): DateTimeImmutable
    {
        $first = Dates::day(sprintf('%04d-%02d-01', $year, $month));
        $last = (int) $first->format('t');

        return $first->setDate($year, $month, min($day, $last));
    }
}
