<?php

namespace Modules\DailyWork\Providers;

use Illuminate\Support\ServiceProvider;

class DailyWorkServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../Views', 'daily-work');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
