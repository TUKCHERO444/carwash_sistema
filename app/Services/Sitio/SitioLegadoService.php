<?php

namespace App\Services\Sitio;

use App\Models\Marca;
use App\Models\Sitio\SitioPagina;
use Illuminate\Support\Facades\DB;

/**
 * Capa de migración del panel histórico `contenido-web`.
 *
 * El formulario anterior se retiró del panel, pero sus datos se conservan
 * para no perder textos/toggles de instalaciones antiguas. Este servicio
 * sabe leerlos, volcarlos al documento nuevo y sincronizar la curaduría de
 * marcas.
 *
 * Feature: sitio-web-editor.
 */
class SitioLegadoService
{
    public function __construct(
        private readonly SitioWebService $sitio,
        private readonly SitioBorradorService $borrador,
    ) {}

    /**
     * Valores guardados por el panel histórico.
     *
     * @return array<string,string>
     */
    public function valores(): array
    {
        try {
            return DB::table('contenido_web')->pluck('valor', 'clave')->toArray();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Aplica los valores históricos sobre un documento base.
     */
    public function documento(string $slug, array $base): array
    {
        $claves = $this->valores();

        if ($claves === []) {
            return $base;
        }

        if ($slug === 'inicio') {
            $this->set($base, 'bloques.marcas.visible', $this->bool($claves['inicio_mostrar_marcas'] ?? null));
            $this->set($base, 'bloques.servicios.visible', $this->bool($claves['inicio_mostrar_servicios'] ?? null));
            $this->set($base, 'bloques.productos.visible', $this->bool($claves['inicio_mostrar_productos'] ?? null));
            $this->set($base, 'bloques.video.visible', $this->bool($claves['inicio_mostrar_proyecto'] ?? null));

            if (! empty($claves['inicio_video_url'])) {
                $this->set($base, 'bloques.video.datos.url', $claves['inicio_video_url']);
            }

            if (! empty($claves['marcas_titulo'])) {
                $this->set($base, 'bloques.marcas.datos.titulo', $claves['marcas_titulo']);
            }
        }

        if ($slug === 'servicios') {
            if (! empty($claves['servicios_intro'])) {
                $this->set($base, 'cabecera.intro', $claves['servicios_intro']);
            }
            if (! empty($claves['servicios_titulo'])) {
                $this->set($base, 'seccion.titulo', $claves['servicios_titulo']);
            }
        }

        if ($slug === 'productos') {
            if (! empty($claves['productos_titulo'])) {
                $this->set($base, 'cabecera.h1', $claves['productos_titulo']);
            }
            if (! empty($claves['productos_intro'])) {
                $this->set($base, 'cabecera.intro', $claves['productos_intro']);
            }
            if (array_key_exists('productos_mostrar_mosaico', $claves)) {
                $this->set($base, 'mosaico.visible', $this->bool($claves['productos_mostrar_mosaico']));
            }
        }

        if ($slug === 'marcas') {
            if (! empty($claves['marcas_titulo'])) {
                $this->set($base, 'cabecera.h1', $claves['marcas_titulo']);
            }
            if (! empty($claves['marcas_intro'])) {
                $this->set($base, 'cabecera.intro', $claves['marcas_intro']);
            }
        }

        return $base;
    }

    /**
     * Migra los valores históricos a los documentos nuevos.
     *
     * Por seguridad, solo toca páginas que siguen con el contenido por
     * defecto (sin ediciones en el panel nuevo), salvo que se fuerce.
     *
     * @return array{actualizadas: array<int,string>, omitidas: array<int,string>}
     */
    public function importar(bool $forzar = false): array
    {
        if ($this->valores() === []) {
            return ['actualizadas' => [], 'omitidas' => []];
        }

        $reporte = ['actualizadas' => [], 'omitidas' => []];

        foreach (['inicio', 'servicios', 'productos', 'marcas'] as $slug) {
            $modelo = SitioPagina::firstOrCreate(
                ['slug' => $slug],
                ['nombre' => SitioDefaults::PAGINAS[$slug] ?? $slug]
            );

            $sinEdiciones = $modelo->publicado === null
                || $modelo->publicado === SitioDefaults::pagina($slug);

            if (! $forzar && ! $sinEdiciones) {
                $reporte['omitidas'][] = $slug;

                continue;
            }

            $documento = $this->documento($slug, $this->sitio->borrador($slug));
            $documento = $this->borrador->limpiarDocumento($slug, $documento);

            if ($documento === $modelo->publicado) {
                $reporte['omitidas'][] = $slug;

                continue;
            }

            $versionAnterior = (int) $modelo->version;
            $modelo->borrador = $documento;
            $modelo->publicado = $documento;
            $modelo->version = $versionAnterior + 1;
            $modelo->publicado_en = now();
            $modelo->save();

            $this->sitio->olvidarCache($slug, $versionAnterior);
            $this->sitio->olvidarCache($slug, (int) $modelo->version);

            $reporte['actualizadas'][] = $slug;
        }

        $this->sincronizarMarcas($this->curaduria());

        return $reporte;
    }

    /**
     * Curaduría histórica de marcas.
     *
     * @return array<int,array{marca_id:int,orden:int}>
     */
    public function curaduria(): array
    {
        $json = $this->valores()['marcas_web'] ?? null;
        $items = is_string($json) ? json_decode($json, true) : null;

        return is_array($items) ? $items : [];
    }

    /**
     * Lleva la curaduría histórica a las columnas nuevas.
     */
    public function sincronizarMarcas(array $curaduria): void
    {
        if ($curaduria === []) {
            return;
        }

        DB::transaction(function () use ($curaduria) {
            Marca::query()->update(['visible_web' => false]);

            foreach ($curaduria as $item) {
                if (! isset($item['marca_id'])) {
                    continue;
                }

                Marca::whereKey((int) $item['marca_id'])->update([
                    'visible_web' => true,
                    'orden' => (int) ($item['orden'] ?? 0),
                ]);
            }
        });
    }

    private function bool(?string $valor): bool
    {
        return in_array($valor, ['1', 'true', 1], true);
    }

    private function set(array &$documento, string $ruta, mixed $valor): void
    {
        $partes = explode('.', $ruta);
        $actual = &$documento;

        foreach ($partes as $indice => $parte) {
            if ($indice === count($partes) - 1) {
                $actual[$parte] = $valor;

                return;
            }

            if (! isset($actual[$parte]) || ! is_array($actual[$parte])) {
                $actual[$parte] = [];
            }

            $actual = &$actual[$parte];
        }
    }
}
