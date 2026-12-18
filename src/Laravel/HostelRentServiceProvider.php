<?php

declare(strict_types=1);

namespace Houstel\HostelRent\Laravel;

use Houstel\HostelRent\HostelRent;
use Illuminate\Support\ServiceProvider;

class HostelRentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(HostelRent::class);
    }
}
