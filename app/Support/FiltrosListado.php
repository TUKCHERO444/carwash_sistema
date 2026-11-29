<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Helpers compartidos por los listados con filtros y búsqueda.
 *
 * Centraliza la normalización del texto, la construcción segura de patrones
 * LIKE, el rango de fechas inclusivo y el orden por whitelist. De este modo
 * todos los módulos se comportan igual y las reglas se prueban una sola vez.
 */
final class FiltrosListado
{
    /**
     * Texto de búsqueda limpio y acotado.
     *
     * Elimina espacios al inicio/fin, colapsa espacios internos y limita la
     * longitud para evitar consultas costosas o patrones desmesurados.
     */
    public static function texto(Request $request, string $clave = 'q', int $max = 80): string
    {
        $texto = trim((string) $request->input($clave, ''));
        $texto = preg_replace('/\s+/u', ' ', $texto) ?? '';

        return mb_substr($texto, 0, $max);
    }

    /**
     * Patrón LIKE seguro.
     *
     * Neutraliza `%` y `_` reemplazándolos por espacios. No se usa
     * `LIKE ... ESCAPE` porque su comportamiento difiere entre SQLite y MySQL;
     * para este dominio no se necesita buscar el carácter literal.
     */
    public static function like(string $texto): string
    {
        return '%'.str_replace(['%', '_'], ' ', $texto).'%';
    }

    /**
     * Cantidad de filtros activos en la URL, sin contar `q` ni `page`.
     *
     * Se usa para el badge del botón que colapsa el bloque de filtros.
     *
     * @param  array<int, string>  $excepto  Parámetros adicionales a ignorar.
     */
    public static function cantidadActivos(Request $request, array $excepto = []): int
    {
        return collect($request->query())
            ->except(array_merge(['page', 'q'], $excepto))
            ->filter(fn ($valor) => $valor !== null && $valor !== '')
            ->count();
    }

    /**
     * Aplica un rango de fechas inclusivo.
     *
     * Para columnas `datetime` usa un intervalo semiabierto: desde las 00:00
     * del día inicial hasta las 00:00 del día siguiente al final. Así el día
     * `hasta` queda incluido sin depender de la hora exacta del registro.
     *
     * Las fechas deben venir validadas como `Y-m-d` por el controlador.
     */
    public static function rangoFechas(
        Builder $query,
        Request $request,
        string $columna = 'created_at'
    ): Builder {
        $desde = $request->filled('desde')
            ? CarbonImmutable::parse($request->input('desde'))->startOfDay()
            : null;

        $hasta = $request->filled('hasta')
            ? CarbonImmutable::parse($request->input('hasta'))->startOfDay()->addDay()
            : null;

        return $query
            ->when($desde, fn (Builder $q) => $q->where($columna, '>=', $desde))
            ->when($hasta, fn (Builder $q) => $q->where($columna, '<', $hasta));
    }

    /**
     * Reglas de validación para un rango numérico (`*_min`, `*_max`).
     *
     * `gte` solo se agrega cuando el mínimo viene informado. Si se agrega
     * siempre, un máximo válido enviado sin mínimo se compara contra un campo
     * ausente y Laravel lo rechaza.
     *
     * @return array<string, array<int, string>>
     */
    public static function reglasRango(
        Request $request,
        string $min = 'total_min',
        string $max = 'total_max'
    ): array {
        $reglas = [
            $min => ['nullable', 'numeric', 'min:0'],
            $max => ['nullable', 'numeric', 'min:0'],
        ];

        if ($request->filled($min)) {
            $reglas[$max][] = 'gte:'.$min;
        }

        return $reglas;
    }

    /**
     * Aplica un orden por whitelist.
     *
     * El valor recibido nunca llega directamente a `orderBy()`: se busca en el
     * mapa de callbacks y, si no existe, se usa el orden por defecto.
     *
     * @param  array<string, callable(Builder): Builder>  $mapa
     */
    public static function orden(
        Builder $query,
        ?string $orden,
        array $mapa,
        string $porDefecto
    ): Builder {
        $callback = $mapa[$orden] ?? $mapa[$porDefecto] ?? null;

        if (! is_callable($callback)) {
            throw new InvalidArgumentException(
                'El mapa de orden no contiene el criterio solicitado ni el orden por defecto.'
            );
        }

        return $callback($query);
    }
}
