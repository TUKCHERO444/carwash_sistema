<?php

namespace App\Console\Commands;

use App\Models\Marca;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Trabajador;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Console\Command;
use Throwable;

/**
 * Sube a Cloudinary las fotos descargadas del catálogo demo y guarda la URL
 * segura en el registro correspondiente (`productos.foto`, `servicios.imagen`,
 * `marcas.foto`, `trabajadores.foto`).
 *
 * Uso:
 *   php artisan catalogo:importar-fotos --dry-run
 *   php artisan catalogo:importar-fotos
 *   php artisan catalogo:importar-fotos --solo=productos --force
 */
class ImportarFotosCatalogo extends Command
{
    protected $signature = 'catalogo:importar-fotos
        {--ruta= : Carpeta con asignacion-*.csv e imágenes (por defecto Downloads/carwash-imagenes)}
        {--solo= : Limita a productos, servicios, marcas o trabajadores}
        {--force : Reemplaza una imagen ya asignada}
        {--dry-run : Muestra lo que haría sin subir ni guardar}';

    protected $description = 'Sube las fotos del catálogo a Cloudinary y asigna la URL a productos, servicios, marcas y trabajadores';

    public function handle(): int
    {
        $base = $this->option('ruta') ?: (rtrim(getenv('USERPROFILE') ?: getenv('HOME'), '\\/')
            .DIRECTORY_SEPARATOR.'Downloads'.DIRECTORY_SEPARATOR.'carwash-imagenes');

        if (! is_dir($base)) {
            $this->error("No existe la carpeta: {$base}");

            return self::FAILURE;
        }

        $solo = strtolower((string) $this->option('solo'));
        $force = (bool) $this->option('force');
        $dry = (bool) $this->option('dry-run');

        $backup = storage_path('app/importaciones/fotos-catalogo-'.now()->format('Ymd-His').'.jsonl');
        if (! $dry) {
            @mkdir(dirname($backup), 0777, true);
        }

        $this->info('Carpeta: '.$base);
        $this->info($dry ? 'Modo simulación: no se sube nada.' : 'Subiendo a Cloudinary…');

        $totales = ['productos' => 0, 'servicios' => 0, 'marcas' => 0, 'trabajadores' => 0, 'omitidos' => 0, 'errores' => 0];

        if ($solo === '' || $solo === 'productos') {
            $filas = $this->leerCsv($base.DIRECTORY_SEPARATOR.'asignacion-productos.csv');
            $this->procesarProductos($base, $filas, $force, $dry, $backup, $totales);
        }

        if ($solo === '' || $solo === 'servicios') {
            $filas = $this->leerCsv($base.DIRECTORY_SEPARATOR.'asignacion-servicios.csv');
            $this->procesarServicios($base, $filas, $force, $dry, $backup, $totales);
        }

        if ($solo === '' || $solo === 'marcas') {
            $filas = $this->leerCsv($base.DIRECTORY_SEPARATOR.'asignacion-marcas.csv');
            $this->procesarMarcas($base, $filas, $force, $dry, $backup, $totales);
        }

        if ($solo === '' || $solo === 'trabajadores') {
            $filas = $this->leerCsv($base.DIRECTORY_SEPARATOR.'asignacion-trabajadores.csv');
            $this->procesarTrabajadores($base, $filas, $force, $dry, $backup, $totales);
        }

        $this->newLine();
        $this->table(['Resultado', 'Cantidad'], [
            ['Productos actualizados', $totales['productos']],
            ['Servicios actualizados', $totales['servicios']],
            ['Marcas actualizadas', $totales['marcas']],
            ['Trabajadores actualizados', $totales['trabajadores']],
            ['Omitidos (ya tenían imagen)', $totales['omitidos']],
            ['Errores', $totales['errores']],
        ]);

        if (! $dry) {
            $this->info('Respaldo de valores anteriores: '.$backup);
        }

        return $totales['errores'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<int, array<string, string>> */
    private function leerCsv(string $ruta): array
    {
        if (! is_file($ruta)) {
            $this->error('No se encontró '.$ruta);

            return [];
        }

        $fh = fopen($ruta, 'r');
        if ($fh === false) {
            return [];
        }

        $cabecera = fgetcsv($fh, 0, ',');
        if ($cabecera === false) {
            fclose($fh);

            return [];
        }

        if (isset($cabecera[0])) {
            $cabecera[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cabecera[0]);
        }

        $filas = [];
        while (($fila = fgetcsv($fh, 0, ',')) !== false) {
            if (count($fila) === count($cabecera)) {
                $filas[] = array_combine($cabecera, $fila);
            }
        }

        fclose($fh);

        return $filas;
    }

    private function procesarProductos(string $base, array $filas, bool $force, bool $dry, string $backup, array &$totales): void
    {
        foreach ($filas as $fila) {
            $id = (int) ($fila['id'] ?? 0);
            $nombre = trim($fila['nombre'] ?? '');
            $archivo = trim($fila['archivo'] ?? '');
            $categoria = trim($fila['categoria'] ?? 'sin-categoria');

            $producto = Producto::find($id);

            if (! $producto || ! $this->mismoNombre($producto->nombre, $nombre)) {
                $this->warn("Producto #{$id} no coincide con '{$nombre}'; se omite.");
                $totales['errores']++;

                continue;
            }

            if ($producto->foto && ! $force) {
                $this->line("· {$producto->nombre}: ya tiene foto (usa --force para reemplazar).");
                $totales['omitidos']++;

                continue;
            }

            $ruta = $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $archivo);
            if (! is_file($ruta)) {
                $this->error("Falta el archivo: {$ruta}");
                $totales['errores']++;

                continue;
            }

            try {
                $url = $this->subir(
                    $ruta,
                    'carwash/productos/'.$this->slug($categoria),
                    $this->slug(pathinfo($archivo, PATHINFO_FILENAME)),
                    $dry
                );

                if (! $dry) {
                    $anterior = $producto->foto;
                    $producto->foto = $url;
                    $producto->save();

                    $this->respaldar($backup, [
                        'tipo' => 'producto', 'id' => $producto->id, 'nombre' => $producto->nombre,
                        'anterior' => $anterior, 'nueva' => $url,
                    ]);
                }

                $this->line("✓ {$producto->nombre} -> {$url}");
                $totales['productos']++;
            } catch (Throwable $e) {
                $this->error("✗ {$producto->nombre}: {$e->getMessage()}");
                $totales['errores']++;
            }
        }
    }

    private function procesarServicios(string $base, array $filas, bool $force, bool $dry, string $backup, array &$totales): void
    {
        foreach ($filas as $fila) {
            $id = (int) ($fila['id'] ?? 0);
            $nombre = trim($fila['nombre'] ?? '');
            $archivo = trim($fila['archivo'] ?? '');
            $grupo = trim($fila['grupo'] ?? 'otros');

            $servicio = Servicio::find($id);

            if (! $servicio || ! $this->mismoNombre($servicio->nombre, $nombre)) {
                $this->warn("Servicio #{$id} no coincide con '{$nombre}'; se omite.");
                $totales['errores']++;

                continue;
            }

            if ($servicio->imagen && ! $force) {
                $this->line("· {$servicio->nombre}: ya tiene imagen (usa --force para reemplazar).");
                $totales['omitidos']++;

                continue;
            }

            $ruta = $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $archivo);
            if (! is_file($ruta)) {
                $this->error("Falta el archivo: {$ruta}");
                $totales['errores']++;

                continue;
            }

            try {
                $url = $this->subir(
                    $ruta,
                    'carwash/servicios/'.$this->slug($grupo),
                    $this->slug(pathinfo($archivo, PATHINFO_FILENAME)),
                    $dry
                );

                if (! $dry) {
                    $anterior = $servicio->imagen;
                    $servicio->imagen = $url;
                    $servicio->save();

                    $this->respaldar($backup, [
                        'tipo' => 'servicio', 'id' => $servicio->id, 'nombre' => $servicio->nombre,
                        'anterior' => $anterior, 'nueva' => $url,
                    ]);
                }

                $this->line("✓ {$servicio->nombre} -> {$url}");
                $totales['servicios']++;
            } catch (Throwable $e) {
                $this->error("✗ {$servicio->nombre}: {$e->getMessage()}");
                $totales['errores']++;
            }
        }
    }

    private function procesarMarcas(string $base, array $filas, bool $force, bool $dry, string $backup, array &$totales): void
    {
        foreach ($filas as $fila) {
            $id = (int) ($fila['id'] ?? 0);
            $nombre = trim($fila['nombre'] ?? '');
            $archivo = trim($fila['archivo'] ?? '');

            $marca = Marca::find($id);

            if (! $marca || ! $this->mismoNombre($marca->nombre, $nombre)) {
                $this->warn("Marca #{$id} no coincide con '{$nombre}'; se omite.");
                $totales['errores']++;

                continue;
            }

            if ($marca->foto && ! $force) {
                $this->line("· {$marca->nombre}: ya tiene logo (usa --force para reemplazar).");
                $totales['omitidos']++;

                continue;
            }

            $ruta = $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $archivo);
            if (! is_file($ruta)) {
                $this->error("Falta el archivo: {$ruta}");
                $totales['errores']++;

                continue;
            }

            try {
                $url = $this->subir($ruta, 'carwash/marcas', $this->slug(pathinfo($archivo, PATHINFO_FILENAME)), $dry);

                if (! $dry) {
                    $anterior = $marca->foto;
                    $marca->foto = $url;
                    $marca->save();

                    $this->respaldar($backup, [
                        'tipo' => 'marca', 'id' => $marca->id, 'nombre' => $marca->nombre,
                        'anterior' => $anterior, 'nueva' => $url,
                    ]);
                }

                $this->line("✓ {$marca->nombre} -> {$url}");
                $totales['marcas']++;
            } catch (Throwable $e) {
                $this->error("✗ {$marca->nombre}: {$e->getMessage()}");
                $totales['errores']++;
            }
        }
    }

    private function procesarTrabajadores(string $base, array $filas, bool $force, bool $dry, string $backup, array &$totales): void
    {
        foreach ($filas as $fila) {
            $id = (int) ($fila['id'] ?? 0);
            $dni = trim($fila['dni'] ?? '');
            $archivo = trim($fila['archivo'] ?? '');

            $trabajador = Trabajador::find($id);

            if (! $trabajador || (string) $trabajador->dni !== $dni) {
                $this->warn("Trabajador #{$id} no coincide con DNI '{$dni}'; se omite.");
                $totales['errores']++;

                continue;
            }

            if ($trabajador->foto && ! $force) {
                $this->line("· {$trabajador->nombre_completo}: ya tiene foto (usa --force para reemplazar).");
                $totales['omitidos']++;

                continue;
            }

            $ruta = $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $archivo);
            if (! is_file($ruta)) {
                $this->error("Falta el archivo: {$ruta}");
                $totales['errores']++;

                continue;
            }

            try {
                $url = $this->subir(
                    $ruta,
                    'carwash/trabajadores',
                    $this->slug($dni !== '' ? $dni : (string) $trabajador->id),
                    $dry
                );

                if (! $dry) {
                    $anterior = $trabajador->foto;
                    $trabajador->foto = $url;
                    $trabajador->save();

                    $this->respaldar($backup, [
                        'tipo' => 'trabajador', 'id' => $trabajador->id, 'nombre' => $trabajador->nombre_completo,
                        'anterior' => $anterior, 'nueva' => $url,
                    ]);
                }

                $this->line("✓ {$trabajador->nombre_completo} -> {$url}");
                $totales['trabajadores']++;
            } catch (Throwable $e) {
                $this->error("✗ {$trabajador->nombre_completo}: {$e->getMessage()}");
                $totales['errores']++;
            }
        }
    }

    private function subir(string $ruta, string $carpeta, string $publicId, bool $dry): string
    {
        if ($dry) {
            return 'https://res.cloudinary.com/demo/image/upload/'.$carpeta.'/'.$publicId.'.jpg';
        }

        $resultado = Cloudinary::uploadApi()->upload($ruta, [
            'folder' => $carpeta,
            'public_id' => $publicId,
            'overwrite' => true,
            'invalidate' => true,
            'resource_type' => 'image',
        ]);

        $url = $resultado['secure_url'] ?? null;

        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new \RuntimeException('Cloudinary no devolvió una URL segura.');
        }

        return $url;
    }

    private function mismoNombre(string $actual, string $esperado): bool
    {
        return mb_strtolower(trim($actual)) === mb_strtolower(trim($esperado));
    }

    private function slug(string $texto): string
    {
        $mapa = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U',
            'ñ' => 'n', 'Ñ' => 'N', 'ç' => 'c', 'Ç' => 'C',
        ];
        $texto = strtr(trim($texto), $mapa);
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = strtolower($ascii !== false ? $ascii : $texto);
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto) ?? '';
        $texto = trim($texto, '-');

        return $texto !== '' ? $texto : 'imagen';
    }

    private function respaldar(string $ruta, array $datos): void
    {
        @file_put_contents(
            $ruta,
            json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL,
            FILE_APPEND
        );
    }
}
