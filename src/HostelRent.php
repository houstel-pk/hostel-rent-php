<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

use DateTimeInterface;

/**
 * One entry point for all calculators. In Laravel it is also available as the `HostelRent` facade.
 */
class HostelRent
{
    public function prorate(int|float $monthlyRent, DateTimeInterface|string $from, DateTimeInterface|string $to, ProrationMethod $method = ProrationMethod::ActualDays): array
    {
        return Proration::rent($monthlyRent, $from, $to, $method);
    }

    public function splitBill(int $total, array $shares, SplitMode $mode = SplitMode::Equal, int|float|null $meterUnits = null): array
    {
        return BillSplitter::split($total, $shares, $mode, $meterUnits);
    }

    /** @return list<string> */
    public function dueDates(int $rentDay, DateTimeInterface|string $from, int $count): array
    {
        return RentSchedule::dueDates($rentDay, $from, $count);
    }

    public function lateFee(int|float $amount, DateTimeInterface|string $dueDate, DateTimeInterface|string $paidDate, string $rule, int|float $value, int $graceDays = 0, int|float|null $cap = null): array
    {
        return LateFee::calculate($amount, $dueDate, $paidDate, $rule, $value, $graceDays, $cap);
    }

    public function settleDeposit(int|float $deposit, array $deductions = []): array
    {
        return DepositSettlement::settle($deposit, $deductions);
    }

    /** @return array<array-key, int> */
    public function allocate(int $total, array $weights): array
    {
        return Allocator::allocate($total, $weights);
    }
}
