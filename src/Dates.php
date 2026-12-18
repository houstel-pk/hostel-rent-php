<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

/** @internal Calendar dates as UTC midnights, so results never shift with the server timezone. */
final class Dates
{
    public static function day(DateTimeInterface|string $date): DateTimeImmutable
    {
        $ymd = $date instanceof DateTimeInterface ? $date->format('Y-m-d') : $date;
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, new DateTimeZone('UTC'));
        if ($d === false || $d->format('Y-m-d') !== $ymd) {
            throw new InvalidArgumentException("[{$ymd}] is not a real date in Y-m-d form.");
        }

        return $d;
    }

    public static function daysBetween(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) round(($b->getTimestamp() - $a->getTimestamp()) / 86400);
    }
}
