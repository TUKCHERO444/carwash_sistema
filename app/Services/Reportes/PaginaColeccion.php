<?php

namespace App\Services\Reportes;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginador;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * Pagina colecciones ya calculadas en memoria. Se usa solo en agregados que
 * no pueden paginarse directamente en SQL (p. ej. la evolución de precios,
 * que agrupa líneas de compra por producto y ordena por cantidad de registros).
 */
final class PaginaColeccion
{
    /**
     * @template T
     *
     * @param  Collection<int, T>  $filas
     * @return LengthAwarePaginator<int, T>
     */
    public static function desde(Collection $filas, int $porPagina = 10, string $nombrePagina = 'page'): LengthAwarePaginator
    {
        $pagina = max(1, Paginator::resolveCurrentPage($nombrePagina));
        $items = $filas->slice(($pagina - 1) * $porPagina, $porPagina)->values();

        return new Paginador($items, $filas->count(), $porPagina, $pagina, [
            'pageName' => $nombrePagina,
        ]);
    }
}
