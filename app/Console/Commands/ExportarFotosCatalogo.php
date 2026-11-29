<?php

namespace App\Console\Commands;

use App\Models\Marca;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Trabajador;
use Illuminate\Console\Command;

/**
 * Exporta las URLs de Cloudinary de productos y servicios a un manifiesto
 * versionado que consumen los seeders.
 *
 * Uso:
 *   php artisan catalogo:exportar-fotos
 *   php artisan catalogo:exportar-fotos --ruta="database/seeders/data/fotos-catalogo.json"
 */
class ExportarFotosCatalogo extends Command
{
    protected $signature = 'catalogo:exportar-fotos
        {--ruta= : Archivo JSON de salida (por defecto database/seeders/data/fotos-catalogo.json)}';

    protected $description = 'Exporta las URLs de fotos de productos y servicios para que los seeders las reutilicen';

    public function handle(): int
    {
        $ruta = $this->option('ruta') ?: database_path('seeders/data/fotos-catalogo.json');

        $productos = Producto::query()
            ->whereNotNull('foto')
            ->where('foto', '!=', '')
            ->orderBy('nombre')
            ->pluck('foto', 'nombre')
            ->all();

        $servicios = Servicio::query()
            ->whereNotNull('imagen')
            ->where('imagen', '!=', '')
            ->orderBy('nombre')
            ->pluck('imagen', 'nombre')
            ->all();

        $marcas = Marca::query()
            ->whereNotNull('foto')
            ->where('foto', '!=', '')
            ->orderBy('nombre')
            ->pluck('foto', 'nombre')
            ->all();

        $trabajadores = Trabajador::query()
            ->whereNotNull('foto')
            ->where('foto', '!=', '')
            ->orderBy('dni')
            ->pluck('foto', 'dni')
            ->all();

        if ($productos === [] && $servicios === [] && $marcas === [] && $trabajadores === []) {
            $this->warn('No hay fotos asignadas; no se escribió el manifiesto.');

            return self::FAILURE;
        }

        $contenido = [
            'generado' => now()->toIso8601String(),
            'productos' => $productos,
            'servicios' => $servicios,
            'marcas' => $marcas,
            'trabajadores' => $trabajadores,
        ];

        @mkdir(dirname($ruta), 0777, true);

        $json = json_encode(
            $contenido,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($json === false || file_put_contents($ruta, $json.PHP_EOL) === false) {
            $this->error('No se pudo escribir '.$ruta);

            return self::FAILURE;
        }

        $this->info('Manifiesto escrito en '.$ruta);
        $this->table(['Tipo', 'Registros con URL'], [
            ['Productos', count($productos)],
            ['Servicios', count($servicios)],
            ['Marcas', count($marcas)],
            ['Trabajadores', count($trabajadores)],
        ]);

        return self::SUCCESS;
    }
}
