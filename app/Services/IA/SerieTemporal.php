<?php

namespace App\Services\IA;

use InvalidArgumentException;

/**
 * Holt-Winters aditivo con estacionalidad semanal y tendencia amortiguada.
 *
 *   l_t = α(y_t − s_{t−m}) + (1−α)(l_{t−1} + φ·b_{t−1})
 *   b_t = β(l_t − l_{t−1}) + (1−β)·φ·b_{t−1}
 *   s_t = γ(y_t − l_{t−1} − φ·b_{t−1}) + (1−γ)·s_{t−m}
 *   ŷ_{t+h} = l_t + (φ + … + φ^h)·b_t + s_{t+h−m}
 *
 * Los parámetros se eligen por búsqueda en rejilla minimizando SSE. La
 * tendencia amortiguada evita que una última semana excepcional proyecte
 * crecimiento infinito.
 */
final class SerieTemporal
{
    private const Z80 = 1.2816;

    private const Z95 = 1.9600;

    /**
     * @param  array<int, float>  $y  serie diaria sin huecos
     * @param  array<int, int>  $feriados  índices que se excluyen del ajuste
     * @return array{
     *   alpha: float, beta: float, gamma: float, phi: float,
     *   nivel: float, tendencia: float, estacional: array<int, float>,
     *   sse: float, sigma: float, n: int, m: int, feriados: array<int, int>
     * }
     */
    public function entrenar(array $y, int $m = 7, array $feriados = []): array
    {
        $y = array_values(array_map('floatval', $y));
        $n = count($y);

        if ($m < 2) {
            throw new InvalidArgumentException('La estacionalidad debe ser al menos de 2 períodos.');
        }

        if ($n < 2 * $m) {
            throw new InvalidArgumentException('La serie necesita al menos dos ciclos completos.');
        }

        $feriados = array_values(array_unique(array_map('intval', $feriados)));
        $mejor = null;

        // φ ascendente: a igual SSE gana el modelo más conservador.
        foreach ($this->rejilla(0.80, 1.00, 0.05) as $phi) {
            foreach ($this->rejilla(0.10, 0.90, 0.10) as $alpha) {
                foreach ($this->rejilla(0.10, 0.90, 0.10) as $beta) {
                    foreach ($this->rejilla(0.10, 0.90, 0.10) as $gamma) {
                        $ajuste = $this->recorrer($y, $m, $alpha, $beta, $gamma, $phi, $feriados);

                        if ($mejor === null || $ajuste['sse'] < $mejor['sse'] - 1e-9) {
                            $mejor = $ajuste + [
                                'alpha' => $alpha,
                                'beta' => $beta,
                                'gamma' => $gamma,
                                'phi' => $phi,
                                'm' => $m,
                                'n' => $n,
                                'feriados' => $feriados,
                            ];
                        }
                    }
                }
            }
        }

        $mejor['sigma'] = Estadistica::desviacion($mejor['residuos']);
        unset($mejor['residuos']);

        return $mejor;
    }

    /**
     * @param  array<string, mixed>  $modelo
     * @return array<int, array{punto: float, inf80: float, sup80: float, inf95: float, sup95: float}>
     */
    public function pronosticar(array $modelo, int $horizonte): array
    {
        return $this->generar(
            $modelo,
            (int) $modelo['n'],
            (int) $modelo['m'],
            max(0, $horizonte),
            (float) ($modelo['sigma'] ?? 0.0)
        );
    }

    /**
     * Validación de origen rodante sobre las últimas observaciones.
     *
     * Los hiperparámetros se estiman una sola vez con la primera ventana de
     * entrenamiento y se mantienen fijos: así el backtest mide el pronóstico
     * y no una reoptimización con información futura.
     *
     * @param  array<int, float>  $y
     * @return array{mae: float, mape: float, naive_mape: float, media_movil_mape: float, observaciones: int, parametros: array<string, float>}
     */
    public function backtest(array $y, int $origenes = 14, int $horizonte = 7, int $m = 7): array
    {
        $y = array_values(array_map('floatval', $y));
        $n = count($y);

        if ($n < 2 * $m + 2) {
            throw new InvalidArgumentException('La serie es demasiado corta para hacer backtest.');
        }

        $origenes = max(1, min($origenes, $n - 2 * $m));
        $primerOrigen = $n - $origenes - 1;

        $modelo = $this->entrenar(array_slice($y, 0, $primerOrigen + 1), $m);

        $erroresModelo = [];
        $porcentajesModelo = [];
        $porcentajesNaive = [];
        $porcentajesMediaMovil = [];

        for ($i = 0; $i < $origenes; $i++) {
            $origen = $primerOrigen + $i;
            $serie = array_slice($y, 0, $origen + 1);

            $estado = $this->recorrer(
                $serie,
                $m,
                (float) $modelo['alpha'],
                (float) $modelo['beta'],
                (float) $modelo['gamma'],
                (float) $modelo['phi'],
                []
            );

            $pasos = min($horizonte, $n - 1 - $origen);
            $pronostico = $this->generar($estado, count($serie), $m, $pasos);

            $mediaMovil = Estadistica::media(array_slice($serie, -7));

            for ($h = 0; $h < $pasos; $h++) {
                $real = $y[$origen + 1 + $h];
                $prediccion = $pronostico[$h]['punto'];

                $erroresModelo[] = abs($real - $prediccion);

                if (abs($real) < 1e-9) {
                    continue;
                }

                $porcentajesModelo[] = abs(($real - $prediccion) / $real) * 100;

                $indiceNaive = $origen + 1 + $h - $m;
                $naive = $indiceNaive >= 0 ? $y[$indiceNaive] : Estadistica::media($serie);
                $porcentajesNaive[] = abs(($real - $naive) / $real) * 100;

                $porcentajesMediaMovil[] = abs(($real - $mediaMovil) / $real) * 100;
            }
        }

        return [
            'mae' => Estadistica::media($erroresModelo),
            'mape' => Estadistica::media($porcentajesModelo),
            'naive_mape' => Estadistica::media($porcentajesNaive),
            'media_movil_mape' => Estadistica::media($porcentajesMediaMovil),
            'observaciones' => count($erroresModelo),
            'parametros' => [
                'alpha' => (float) $modelo['alpha'],
                'beta' => (float) $modelo['beta'],
                'gamma' => (float) $modelo['gamma'],
                'phi' => (float) $modelo['phi'],
            ],
        ];
    }

    /**
     * Pronóstico naive estacional: repite el valor de hace m períodos.
     *
     * @param  array<int, float>  $y
     * @return array<int, float>
     */
    public function predecirNaiveEstacional(array $y, int $horizonte, int $m = 7): array
    {
        $serie = array_values(array_map('floatval', $y));
        $pronostico = [];

        for ($h = 0; $h < $horizonte; $h++) {
            $indice = count($serie) - $m;
            $valor = $indice >= 0 ? $serie[$indice] : Estadistica::media($serie);

            $pronostico[] = $valor;
            $serie[] = $valor;
        }

        return $pronostico;
    }

    /**
     * Pronóstico por media móvil de la ventana indicada.
     *
     * @param  array<int, float>  $y
     * @return array<int, float>
     */
    public function predecirMediaMovil(array $y, int $horizonte, int $ventana = 7): array
    {
        $serie = array_values(array_map('floatval', $y));
        $pronostico = [];

        for ($h = 0; $h < $horizonte; $h++) {
            $valor = Estadistica::media(array_slice($serie, -$ventana));

            $pronostico[] = $valor;
            $serie[] = $valor;
        }

        return $pronostico;
    }

    /**
     * Ejecuta el filtro sobre una serie y devuelve el estado final.
     *
     * @param  array<int, float>  $y
     * @param  array<int, int>  $feriados
     * @return array{sse: float, nivel: float, tendencia: float, estacional: array<int, float>, residuos: array<int, float>}
     */
    private function recorrer(
        array $y,
        int $m,
        float $alpha,
        float $beta,
        float $gamma,
        float $phi,
        array $feriados
    ): array {
        $nivel = Estadistica::media(array_slice($y, 0, $m));
        $tendencia = (Estadistica::media(array_slice($y, $m, $m)) - $nivel) / $m;

        $estacional = [];
        for ($i = 0; $i < $m; $i++) {
            $estacional[$i] = $y[$i] - $nivel;
        }

        $sse = 0.0;
        $residuos = [];

        foreach ($y as $t => $valor) {
            if (in_array($t, $feriados, true)) {
                continue; // feriado: se excluye del ajuste, no se aprende como caída
            }

            $indice = $t % $m;
            $prediccion = $nivel + $phi * $tendencia + $estacional[$indice];

            $error = $valor - $prediccion;
            $residuos[] = $error;
            $sse += $error ** 2;

            $nivelPrevio = $nivel;

            $nivel = $alpha * ($valor - $estacional[$indice])
                + (1 - $alpha) * ($nivelPrevio + $phi * $tendencia);

            $tendencia = $beta * ($nivel - $nivelPrevio)
                + (1 - $beta) * $phi * $tendencia;

            $estacional[$indice] = $gamma * ($valor - $nivelPrevio - $phi * $tendencia)
                + (1 - $gamma) * $estacional[$indice];
        }

        return [
            'sse' => $sse,
            'nivel' => $nivel,
            'tendencia' => $tendencia,
            'estacional' => $estacional,
            'residuos' => $residuos,
        ];
    }

    /**
     * @param  array<string, mixed>  $estado
     * @return array<int, array{punto: float, inf80: float, sup80: float, inf95: float, sup95: float}>
     */
    private function generar(array $estado, int $n, int $m, int $horizonte, float $sigma = 0.0): array
    {
        $pronostico = [];
        $acumuladoTendencia = 0.0;

        for ($h = 1; $h <= $horizonte; $h++) {
            $acumuladoTendencia += ($estado['phi'] ?? 1.0) ** $h;

            $indice = ($n + $h - 1) % $m;
            $punto = $estado['nivel']
                + $acumuladoTendencia * $estado['tendencia']
                + ($estado['estacional'][$indice] ?? 0.0);

            $punto = max(0.0, $punto);

            $pronostico[] = [
                'punto' => $punto,
                'inf80' => max(0.0, $punto - self::Z80 * $sigma),
                'sup80' => $punto + self::Z80 * $sigma,
                'inf95' => max(0.0, $punto - self::Z95 * $sigma),
                'sup95' => $punto + self::Z95 * $sigma,
            ];
        }

        return $pronostico;
    }

    /**
     * @return array<int, float>
     */
    private function rejilla(float $minimo, float $maximo, float $paso): array
    {
        $valores = [];

        for ($valor = $minimo; $valor <= $maximo + 1e-9; $valor += $paso) {
            $valores[] = round($valor, 2);
        }

        return $valores;
    }
}
