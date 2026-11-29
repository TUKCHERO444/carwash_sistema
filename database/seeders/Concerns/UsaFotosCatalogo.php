<?php

namespace Database\Seeders\Concerns;

/**
 * Lee el manifiesto de fotos de Cloudinary exportado por
 * `php artisan catalogo:exportar-fotos`.
 *
 * El seeder nunca llama a Cloudinary ni a Internet: solo copia la URL del
 * manifiesto al registro correspondiente. Si el archivo no existe o un
 * registro no está en él, el campo se deja como está.
 */
trait UsaFotosCatalogo
{
    private static ?array $manifiestoFotos = null;

    /** @return array{productos?: array<string, string>, servicios?: array<string, string>} */
    private function manifiestoFotos(): array
    {
        if (self::$manifiestoFotos === null) {
            $ruta = dirname(__DIR__).DIRECTORY_SEPARATOR.'data'.DIRECTORY_SEPARATOR.'fotos-catalogo.json';

            self::$manifiestoFotos = is_file($ruta)
                ? (json_decode((string) file_get_contents($ruta), true) ?: [])
                : [];
        }

        return self::$manifiestoFotos;
    }

    protected function fotoProducto(string $nombre): ?string
    {
        $url = $this->manifiestoFotos()['productos'][$nombre] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }

    protected function imagenServicio(string $nombre): ?string
    {
        $url = $this->manifiestoFotos()['servicios'][$nombre] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }

    protected function fotoMarca(string $nombre): ?string
    {
        $url = $this->manifiestoFotos()['marcas'][$nombre] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }

    protected function fotoTrabajador(string $dni): ?string
    {
        $url = $this->manifiestoFotos()['trabajadores'][$dni] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }
}
