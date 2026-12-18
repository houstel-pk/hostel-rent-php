<?php

declare(strict_types=1);

namespace Houstel\HostelRent;

enum SplitMode: string
{
    case Equal = 'equal';
    case Days = 'days';
    case Units = 'units';
}
