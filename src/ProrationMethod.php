<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

enum ProrationMethod: string
{
    /** A day costs the monthly rent divided by the days in that month (28 to 31). */
    case ActualDays = 'actual';

    /** A day always costs the monthly rent divided by 30. */
    case ThirtyDays = 'thirty';
}
