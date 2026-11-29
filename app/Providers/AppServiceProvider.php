<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Models\User;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Services\CajaService;
use App\Services\CarritoService;
use App\Services\Sitio\SitioWebService;
use App\Support\ProductionSecurityGuard;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SitioWebService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ProductionSecurityGuard::assertSafeConfiguration();

        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Gate::before(function ($user, $ability) {
            return $user->hasRole('Administrador') ? true : null;
        });

        View::composer(['publica.*', 'layouts.publica'], function ($view) {
            $view->with('sitio', app(SitioWebService::class));
        });

        View::composer('publica.partials.header', function ($view) {
            $view->with('categoriasMenu', $this->categoriasPublicas());
            $view->with('carritoConteo', app(CarritoService::class)->conteoParaHeader(auth()->user()));
        });

        View::composer(['layouts.app', 'ventas.*', 'lavados.*', 'cambio-aceite.*'], function ($view) {
            $usuario = auth()->user();

            // Estado real de la caja: gobierna el congelamiento visual
            // (`data-caja-activa`) y el aviso de caja cerrada. No depende del
            // permiso, a diferencia de `cajaAbiertaGlobal`, que mantiene su
            // semántica (acceso-caja + caja) para la guardia de cierre.
            $cajaActiva = $usuario !== null
                && app(CajaService::class)->getCajaActiva() !== null;

            $view->with('cajaActivaGlobal', $cajaActiva);
            $view->with('cajaAbiertaGlobal', $usuario?->can('acceso-caja') && $cajaActiva);
        });
    }

    /**
     * Categorías activas para el dropdown "Productos" de la web pública.
     * Solo se publican las categorías del panel que tienen al menos un
     * producto activo y con stock de calidad para la tienda.
     */
    private function categoriasPublicas()
    {
        return Categoria::whereHas('productos', fn ($query) => $query->where('activo', true))
            ->withCount('productos as productos_count')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'slug', 'descripcion']);
    }
}
