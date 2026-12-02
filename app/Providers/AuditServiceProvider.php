<?php

namespace App\Providers;

use App\Models\AjusteInventario;
use App\Models\Asistencia;
use App\Models\Caja;
use App\Models\CajaConciliacion;
use App\Models\CambioAceite;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\CompraPago;
use App\Models\DevolucionVenta;
use App\Models\EgresoCaja;
use App\Models\Lavado;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\Sitio\EquipoWeb;
use App\Models\Sitio\SitioAjuste;
use App\Models\Sitio\SitioMedio;
use App\Models\Sitio\SitioPagina;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\Venta;
use App\Observers\AuditModelObserver;
use App\Services\AuditService;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AuditServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(AuditService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $modelos = [
            User::class,
            Role::class,
            Trabajador::class,
            Asistencia::class,
            Producto::class,
            Categoria::class,
            Marca::class,
            Proveedor::class,
            Compra::class,
            CompraPago::class,
            AjusteInventario::class,
            Servicio::class,
            TipoVehiculo::class,
            MetodoPago::class,
            Cliente::class,
            Vehiculo::class,
            Venta::class,
            DevolucionVenta::class,
            CambioAceite::class,
            Lavado::class,
            Caja::class,
            EgresoCaja::class,
            CajaConciliacion::class,
            SitioPagina::class,
            SitioAjuste::class,
            SitioMedio::class,
            EquipoWeb::class,
        ];

        foreach ($modelos as $modelo) {
            $modelo::observe(AuditModelObserver::class);
        }

        $this->app->terminating(function () {
            $this->app->make(AuditService::class)->reiniciarContexto();
        });
    }
}
