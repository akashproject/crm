<?php

namespace App\Modules\Administrator\Providers;

use App\Modules\Administrator\View\Components\AdminLayout;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AdministratorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (is_dir(__DIR__.'/../Database/Migrations')) {
            $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        }

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'administrator');

        Blade::component(AdminLayout::class, 'admin-layout');
        Blade::componentNamespace('App\\Modules\\Administrator\\View\\Components', 'administrator');
    }
}
