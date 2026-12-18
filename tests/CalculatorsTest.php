<?php

declare(strict_types=1);

namespace Houstel\HostelRent\Tests;

use Houstel\HostelRent\Allocator;
use Houstel\HostelRent\BillSplitter;
use Houstel\HostelRent\DepositSettlement;
use Houstel\HostelRent\HostelRent;
use Houstel\HostelRent\LateFee;
use Houstel\HostelRent\Proration;
use Houstel\HostelRent\ProrationMethod;
use Houstel\HostelRent\RentSchedule;
use Houstel\HostelRent\SplitMode;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CalculatorsTest extends TestCase
{
    public function test_allocate_adds_up_exactly(): void
    {
        $this->assertSame([34, 33, 33], Allocator::allocate(100, [1, 1, 1]));
        $this->assertSame(['a' => 0, 'b' => 10], Allocator::allocate(10, ['a' => 0, 'b' => 1]));
        for ($total = 0; $total < 500; $total += 37) {
            $this->assertSame($total, array_sum(Allocator::allocate($total, [3, 7, 11, 13])));
        }
    }

    public function test_allocate_rejects_zero_weights(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Allocator::allocate(10, [0, 0]);
    }

    public function test_half_month(): void
    {
        $r = Proration::rent(15000, '2026-11-16', '2026-11-30');
        $this->assertSame(15, $r['days']);
        $this->assertSame(7500, $r['amount']);
    }

    public function test_full_month_is_exactly_the_rent(): void
    {
        $r = Proration::rent(15000, '2026-02-01', '2026-02-28');
        $this->assertSame(15000, $r['amount']);
        $this->assertTrue($r['months'][0]['full']);
    }

    public function test_two_months_each_priced_by_its_own_days(): void
    {
        $r = Proration::rent(31000, '2026-01-22', '2026-02-07');
        $this->assertSame(17, $r['days']);
        $this->assertSame([10000, 7750], array_column($r['months'], 'amount'));
        $this->assertSame(17750, $r['amount']);
    }

    public function test_thirty_day_rule(): void
    {
        $this->assertSame(6000, Proration::rent(18000, '2026-01-01', '2026-01-10', ProrationMethod::ThirtyDays)['amount']);
    }

    public function test_dates_ignore_server_timezone(): void
    {
        $tz = date_default_timezone_get();
        date_default_timezone_set('Asia/Karachi');
        try {
            $r = Proration::rent(29000, new \DateTimeImmutable('2028-02-01 00:30', new \DateTimeZone('Asia/Karachi')), '2028-02-01');
            $this->assertSame(1, $r['days']);
            $this->assertSame(1000, $r['amount']);
        } finally {
            date_default_timezone_set($tz);
        }
    }

    public function test_impossible_date_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Proration::rent(1000, '2026-02-30', '2026-03-01');
    }

    public function test_split_by_days(): void
    {
        $r = BillSplitter::split(9000, [['name' => 'Ali', 'days' => 30], ['name' => 'Bilal', 'days' => 15]], SplitMode::Days);
        $this->assertSame([6000, 3000], array_column($r['shares'], 'amount'));
    }

    public function test_split_by_units_with_common_use(): void
    {
        $r = BillSplitter::split(30000, [
            ['name' => 'Room 1', 'units' => 200, 'people' => 2],
            ['name' => 'Room 2', 'units' => 300, 'people' => 3],
        ], SplitMode::Units, 600);
        $this->assertSame(100, $r['common_units']);
        $this->assertEqualsWithDelta(50.0, $r['rate_per_unit'], 1e-9);
        $this->assertSame([12000, 18000], array_column($r['shares'], 'amount'));
        $this->assertSame([6000, 6000], array_column($r['shares'], 'per_person'));
    }

    public function test_split_rejects_low_main_meter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BillSplitter::split(1000, [['units' => 20]], SplitMode::Units, 10);
    }

    public function test_due_dates_keep_the_rent_day(): void
    {
        $this->assertSame(
            ['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30'],
            RentSchedule::dueDates(31, '2026-01-31', 4),
        );
        $this->assertSame(['2028-02-29'], RentSchedule::dueDates(30, '2028-02-01', 1));
        $this->assertSame(['2026-12-05', '2027-01-05'], RentSchedule::dueDates(5, '2026-11-20', 2));
    }

    public function test_period_starting(): void
    {
        $this->assertSame(['from' => '2026-01-31', 'to' => '2026-02-27'], RentSchedule::periodStarting(31, '2026-01-31'));
    }

    public function test_late_fee_rules(): void
    {
        $this->assertSame(500, LateFee::calculate(15000, '2026-12-05', '2026-12-12', LateFee::FLAT, 500)['fee']);
        $this->assertSame(500, LateFee::calculate(15000, '2026-12-05', '2026-12-12', LateFee::PER_DAY, 100, 2)['fee']);
        $this->assertSame(750, LateFee::calculate(15000, '2026-12-05', '2026-12-12', LateFee::PERCENT, 5)['fee']);
        $this->assertSame(300, LateFee::calculate(15000, '2026-12-05', '2026-12-12', LateFee::PER_DAY, 100, 0, 300)['fee']);
        $this->assertSame(0, LateFee::calculate(15000, '2026-12-05', '2026-12-04', LateFee::FLAT, 500)['fee']);
    }

    public function test_deposit(): void
    {
        $r = DepositSettlement::settle(20000, ['unpaid_rent' => 5000, 'damages' => 2000]);
        $this->assertSame(13000, $r['refund']);
        $this->assertSame(0, $r['still_owed']);
        $this->assertSame(3000, DepositSettlement::settle(5000, ['unpaid_rent' => 8000])['still_owed']);
    }

    public function test_entry_point_delegates(): void
    {
        $h = new HostelRent;
        $this->assertSame(7500, $h->prorate(15000, '2026-11-16', '2026-11-30')['amount']);
        $this->assertSame([5, 5], $h->allocate(10, [1, 1]));
    }
}
