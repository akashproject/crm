<?php

namespace App\Modules\Administrator\Providers;

use Illuminate\Support\ServiceProvider;

class AdministratorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
