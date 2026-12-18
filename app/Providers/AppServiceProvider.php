<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ENCABEZADERO: AppServiceProvider - Provider de servicios de Laravel
 * DETALLES: Registra y bootstrap los servicios de la aplicación.
 *          Puede dejarse vacío o registrar bindings personalizados.
 *          Laravel usa este provider para bootstrapping general.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
