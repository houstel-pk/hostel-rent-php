<?php

declare(strict_types=1);

namespace Houstel\HostelRent\Laravel;

use Houstel\HostelRent\HostelRent;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array prorate(int|float $monthlyRent, \DateTimeInterface|string $from, \DateTimeInterface|string $to, \Houstel\HostelRent\ProrationMethod $method = \Houstel\HostelRent\ProrationMethod::ActualDays)
 * @method static array splitBill(int $total, array $shares, \Houstel\HostelRent\SplitMode $mode = \Houstel\HostelRent\SplitMode::Equal, int|float|null $meterUnits = null)
 * @method static array dueDates(int $rentDay, \DateTimeInterface|string $from, int $count)
 * @method static array lateFee(int|float $amount, \DateTimeInterface|string $dueDate, \DateTimeInterface|string $paidDate, string $rule, int|float $value, int $graceDays = 0, int|float|null $cap = null)
 * @method static array settleDeposit(int|float $deposit, array $deductions = [])
 * @method static array allocate(int $total, array $weights)
 *
 * @see HostelRent
 */
class HostelRentFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return HostelRent::class;
    }
}
