<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Zona horaria e idioma de la pizzería (ver config/pizzeria.php).
        $timezone = config('pizzeria.timezone');
        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);

        $locale = config('pizzeria.locale');
        $this->app->setLocale($locale);
        Carbon::setLocale($locale);
    }
}
