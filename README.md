# hostel-rent (PHP)

[![tests](https://github.com/houstel-pk/hostel-rent-php/actions/workflows/tests.yml/badge.svg)](https://github.com/houstel-pk/hostel-rent-php/actions/workflows/tests.yml)

Rent maths for hostels, PGs and shared rentals, in plain PHP 8.1+ with optional Laravel
auto-discovery. No dependencies.

- **Prorated rent** for stays that start or end mid-month, each month priced by its own days (or a 30-day rule)
- **Bill splitting** by days stayed, sub-meter units (common use shared by headcount) or equally
- **Rent-day due dates** that keep their day: joined on the 31st means due 28/29 Feb, then 31 March again
- **Late fees** (flat, per day or percent) with grace days and a cap
- **Deposit settlement** at check-out: refund or amount still owed, line by line
- **Exact splits**: money is shared with the largest remainder method, so parts always add up to the total

It grew out of the billing problems we see every day at [Houstel.pk](https://houstel.pk), a hostel
finder and [hostel management software](https://houstel.pk/hostel-management-system) for Pakistan.
This package is written from scratch for open use; it is not Houstel's production code.

## Install

```bash
composer require houstel/hostel-rent
```

## Use

```php
use Houstel\HostelRent\Proration;
use Houstel\HostelRent\BillSplitter;
use Houstel\HostelRent\SplitMode;
use Houstel\HostelRent\RentSchedule;
use Houstel\HostelRent\LateFee;
use Houstel\HostelRent\DepositSettlement;

// A resident stays from 22 January to 7 February at Rs 31,000 a month.
Proration::rent(31000, '2026-01-22', '2026-02-07');
// ['days' => 17, 'amount' => 17750, 'months' => [
//     ['month' => '2026-01', 'days' => 10, 'days_in_month' => 31, 'full' => false, 'amount' => 10000],
//     ['month' => '2026-02', 'days' => 7,  'days_in_month' => 28, 'full' => false, 'amount' => 7750]]]

// Rs 30,000 bill, main meter 600 units, two rooms with sub-meters.
BillSplitter::split(30000, [
    ['name' => 'Room 1', 'units' => 200, 'people' => 2],
    ['name' => 'Room 2', 'units' => 300, 'people' => 3],
], SplitMode::Units, meterUnits: 600);
// 100 common units shared 2:3 -> Room 1 pays 12,000 (6,000 each), Room 2 pays 18,000 (6,000 each)

RentSchedule::dueDates(31, '2026-01-31', 4);
// ['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30']

LateFee::calculate(15000, '2026-12-05', '2026-12-12', LateFee::PER_DAY, 100, graceDays: 2);
// ['days_late' => 7, 'chargeable_days' => 5, 'fee' => 500, 'total_due' => 15500]

DepositSettlement::settle(20000, ['unpaid_rent' => 5000, 'damages' => 2000]);
// ['deposit' => 20000, 'deductions' => 7000, 'refund' => 13000, 'still_owed' => 0, 'lines' => [...]]
```

### Laravel

The service provider and the `HostelRent` facade are auto-discovered:

```php
use HostelRent;

$rent = HostelRent::prorate($booking->monthly_rent, $booking->check_in, $periodEnd)['amount'];
```

Or inject `Houstel\HostelRent\HostelRent`.

## Rules worth knowing

- Dates are calendar dates (`Y-m-d` strings or any `DateTimeInterface`) and are handled as UTC midnights,
  so a server in UTC+5 never charges a day early or late.
- Both the first and the last day are charged. A full calendar month always costs exactly the monthly rent.
- Invalid input (an impossible date, a main meter below the sub-meters, negative amounts) throws
  `InvalidArgumentException` with a plain message.

## Tests

```bash
composer install
composer test
```

## Related

- [Hostel calculators](https://houstel-pk.github.io/hostel-calculators/): the same maths in the browser, plus
  occupancy and break-even, with a JavaScript library.
- [What a hostel seat costs in Pakistani cities](https://houstel.pk/hostel-rents), from live listings.

MIT License. Made by [Houstel.pk](https://houstel.pk).
