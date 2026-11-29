<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Sitio\EquipoWeb;
use App\Models\Sitio\SitioAjuste;
use App\Models\Sitio\SitioPagina;
use App\Services\Sitio\SitioDefaults;
use Illuminate\Database\Seeder;

/**
 * Documentos iniciales del sitio: espejo de la web actual.
 *
 * Idempotente: no sobrescribe páginas ya editadas ni ajustes publicados.
 * Feature: sitio-web-editor.
 */
class SitioWebSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SitioDefaults::PAGINAS as $slug => $nombre) {
            $documento = SitioDefaults::pagina($slug);

            SitioPagina::firstOrCreate(
                ['slug' => $slug],
                [
                    'nombre' => $nombre,
                    'publicado' => $documento,
                    'borrador' => $documento,
                    'version' => 1,
                    'publicado_en' => now(),
                ]
            );
        }

        foreach (SitioDefaults::ajustes() as $clave => $valor) {
            SitioAjuste::firstOrCreate(
                ['clave' => $clave],
                ['valor' => $valor, 'borrador' => $valor]
            );
        }

        $this->sembrarEquipo();
        $this->ordenarCategorias();
        $this->ordenarMarcas();
    }

    private function sembrarEquipo(): void
    {
        if (EquipoWeb::query()->exists()) {
            return;
        }

        foreach (SitioDefaults::equipo() as $orden => $persona) {
            EquipoWeb::create($persona + ['visible' => true, 'orden' => $orden]);
        }
    }

    private function ordenarCategorias(): void
    {
        if ((int) Categoria::max('orden') > 0) {
            return;
        }

        Categoria::orderBy('nombre')->get()->each(function (Categoria $categoria, int $indice) {
            $categoria->update(['orden' => $indice, 'visible_web' => true]);
        });
    }

    private function ordenarMarcas(): void
    {
        if (Marca::where('visible_web', true)->exists()) {
            return;
        }

        Marca::orderBy('nombre')->get()->each(function (Marca $marca, int $indice) {
            $marca->update(['orden' => $indice, 'visible_web' => true]);
        });
    }
}
