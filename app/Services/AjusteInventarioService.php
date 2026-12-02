<?php

namespace App\Services;

use App\Models\AjusteInventario;
use App\Models\DetalleAjusteInventario;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AjusteInventarioService
{
    /**
     * Crea un ajuste de inventario completo con sus líneas y movimientos Kardex.
     *
     * Modelo de captura: cada línea expresa el **stock final** que debe quedar
     * para el producto (lo que el usuario contó o el estado al que quiere
     * llevarlo), nunca un incremento ni un decremento. El servicio calcula la
     * diferencia contra el stock bloqueado en ese momento, decide si el
     * movimiento es entrada o salida y registra el Kardex. El tipo de ajuste
     * solo define la fuente (motivo) del movimiento.
     *
     * @param  array  $data  Datos validados del formulario
     * @param  User  $user  Usuario que realiza el ajuste
     */
    public function crear(array $data, User $user): AjusteInventario
    {
        return DB::transaction(function () use ($data, $user) {
            $lineas = $this->prepararLineas($data['lineas'] ?? []);

            if (empty($lineas)) {
                throw new \RuntimeException('No se recibieron líneas válidas para el ajuste.');
            }

            $correlativo = $this->siguienteCorrelativo();

            // La etiqueta se anota ANTES del create para que el evento
            // `created` del observer de auditoría la consuma.
            app(AuditService::class)->anotarAccion('crear ajuste');

            $ajuste = AjusteInventario::create([
                'correlativo' => $correlativo,
                'tipo' => $data['tipo'],
                'motivo' => $data['motivo'] ?? null,
                'observaciones' => $data['observaciones'] ?? null,
                'user_id' => $user->id,
            ]);

            $lineasConMovimiento = 0;

            foreach ($lineas as $linea) {
                if ($this->procesarLinea($ajuste, $linea)) {
                    $lineasConMovimiento++;
                }
            }

            // Si ninguna línea cambia el stock, el documento no tiene sentido:
            // se revierte la cabecera (y con ella la auditoría) dentro de la
            // misma transacción.
            if ($lineasConMovimiento === 0) {
                throw new \RuntimeException(
                    'Ninguna línea cambia el stock: todas las cantidades coinciden con el stock actual.'
                );
            }

            return $ajuste->refresh();
        });
    }

    /**
     * Normaliza las líneas a `producto_id` + `stock_objetivo` y las ordena por
     * producto.
     *
     * El orden ascendente es el orden en que se toman los locks, de modo que
     * dos ajustes concurrentes con los mismos productos no se bloqueen en
     * sentidos opuestos (evita deadlocks). El delta se calcula después, ya con
     * el producto bloqueado, para no trabajar con un stock desactualizado.
     *
     * @return array<int, array{producto_id: int, stock_objetivo: int}>
     */
    private function prepararLineas(array $lineas): array
    {
        return collect($lineas)
            ->map(fn ($linea) => [
                'producto_id' => (int) ($linea['producto_id'] ?? 0),
                'stock_objetivo' => (int) ($linea['cantidad'] ?? 0),
            ])
            ->filter(fn ($linea) => $linea['producto_id'] > 0)
            ->sortBy('producto_id')
            ->values()
            ->all();
    }

    /**
     * Aplica una línea dentro de la transacción.
     *
     * @return bool `false` cuando el stock objetivo coincide con el actual (no genera movimiento).
     */
    private function procesarLinea(AjusteInventario $ajuste, array $linea): bool
    {
        $producto = Producto::lockForUpdate()->findOrFail($linea['producto_id']);

        if (! $producto->activo) {
            throw new \RuntimeException("El producto {$producto->nombre} está inactivo.");
        }

        if ($ajuste->tipo === 'consumo_interno' && ! $producto->esConsumoInterno()) {
            throw new \RuntimeException(
                "El producto {$producto->nombre} no está marcado como consumo interno. "
                .'Solo los insumos de consumo interno se descuentan con este tipo de ajuste.'
            );
        }

        $stockAntes = (int) $producto->stock;
        $stockObjetivo = (int) $linea['stock_objetivo'];

        // Defensa en profundidad: la validación ya garantiza ≥ 0, pero el
        // stock nunca debe quedar negativo aunque el servicio se invoque
        // directamente (tinker, consola, otro controlador).
        if ($stockObjetivo < 0) {
            throw new \RuntimeException("El stock final de {$producto->nombre} no puede ser negativo.");
        }

        $delta = $stockObjetivo - $stockAntes;

        if ($delta === 0) {
            return false;
        }

        $this->validarSigno($ajuste, $delta, $producto, $stockAntes, $stockObjetivo);

        $fuente = $this->fuenteParaTipo($ajuste->tipo);

        // El stock se reemplaza por el declarado; `inventario` se alinea con
        // él porque el ajuste fija la nueva base del ciclo de alertas.
        $producto->update([
            'stock' => $stockObjetivo,
            'inventario' => $stockObjetivo,
        ]);

        app(KardexService::class)->registrar(
            $producto,
            $delta > 0 ? 'entrada' : 'salida',
            abs($delta),
            $stockAntes,
            $stockObjetivo,
            $fuente,
            $ajuste->correlativo,
            app(CostoPromedioService::class)->obtenerCpp($producto),
        );

        DetalleAjusteInventario::create([
            'ajuste_id' => $ajuste->id,
            'producto_id' => $producto->id,
            'cantidad' => $delta, // firmado: + entrada, - salida
            'stock_antes' => $stockAntes,
            'stock_despues' => $stockObjetivo,
        ]);

        return true;
    }

    /**
     * Verifica que el tipo de ajuste respete el sentido del movimiento.
     *
     * Los tipos de salida no pueden aumentar stock; el ajuste positivo no
     * puede reducirlo. El conteo físico queda libre en ambos sentidos.
     *
     * @throws \RuntimeException
     */
    private function validarSigno(
        AjusteInventario $ajuste,
        int $delta,
        Producto $producto,
        int $stockAntes,
        int $stockObjetivo
    ): void {
        $signo = AjusteInventario::signoParaTipo($ajuste->tipo);
        $etiqueta = AjusteInventario::TIPOS[$ajuste->tipo] ?? $ajuste->tipo;

        if ($signo === 'salida' && $delta > 0) {
            throw new \RuntimeException(
                "El ajuste «{$etiqueta}» solo registra salidas: el stock final de {$producto->nombre} "
                ."({$stockObjetivo}) es mayor al actual ({$stockAntes}). "
                .'Para aumentar stock usa el tipo «Ajuste Positivo».'
            );
        }

        if ($signo === 'entrada' && $delta < 0) {
            throw new \RuntimeException(
                "El ajuste «{$etiqueta}» solo registra entradas: el stock final de {$producto->nombre} "
                ."({$stockObjetivo}) es menor al actual ({$stockAntes}). "
                .'Para reducir stock usa «Ajuste Negativo», «Daño» o «Consumo Interno».'
            );
        }
    }

    /**
     * Fuente de Kardex según el tipo de ajuste (el motivo del movimiento).
     * El signo del movimiento lo determina la diferencia contra el stock real.
     */
    private function fuenteParaTipo(string $tipoAjuste): string
    {
        return match ($tipoAjuste) {
            'positivo' => 'ajuste_positivo',
            'negativo' => 'ajuste_negativo',
            'daño' => 'daño',
            'consumo_interno' => 'consumo_interno',
            'conteo_fisico' => 'conteo_fisico',
            default => throw new \InvalidArgumentException("Tipo de ajuste inválido: {$tipoAjuste}"),
        };
    }

    /**
     * Genera el siguiente correlativo AJU-XXXX.
     */
    private function siguienteCorrelativo(): string
    {
        return app(CorrelativoService::class)->siguiente('AJU');
    }
}
