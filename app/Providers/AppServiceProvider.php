<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // Sustituir por la implementación real cuando estén las tablas de lotería.
        $this->app->bind(
            \App\Services\Loteria\HistoricoLoteria::class,
            \App\Services\Loteria\HistoricoPendiente::class
        );
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
