<?php

namespace App\Services\IA;

use InvalidArgumentException;

/**
 * Regresión lineal múltiple con regularización ridge.
 *
 * Se ajusta sobre variables estandarizadas (mejora el condicionamiento) y se
 * devuelven los coeficientes en la escala original, para que puedan leerse
 * como "minutos por unidad". El intercepto se recalibra tras aplicar las
 * restricciones de signo, de modo que la predicción media no se desplace.
 *
 *   y ≈ β0 + Σ βj·xj
 */
final class RegresionLineal
{
    /**
     * Entrena el modelo y devuelve su estado completo.
     *
     * @param  array<int, array<int, float>>  $x  filas sin intercepto
     * @param  array<int, float>  $y
     * @param  array<string, int>  $restricciones  columna => +1 (≥ 0) | -1 (≤ 0)
     * @param  array<int, string>  $columnas  nombres de las columnas de $x
     * @return array{
     *   beta: array<int, float>, beta0: float,
     *   medias: array<int, float>, desviaciones: array<int, float>,
     *   se: array<int, float>, columnas: array<int, string>,
     *   n: int, p: int, sse: float, sigma2: float
     * }
     */
    public function entrenar(
        array $x,
        array $y,
        float $lambda = 1.0,
        array $restricciones = [],
        array $columnas = []
    ): array {
        $n = count($x);

        if ($n === 0 || $n !== count($y)) {
            throw new InvalidArgumentException('X e Y deben tener el mismo número de filas y no estar vacíos.');
        }

        $p = count($x[0] ?? []);

        if ($p === 0) {
            throw new InvalidArgumentException('Cada fila de X debe tener al menos una variable.');
        }

        foreach ($x as $fila) {
            if (count($fila) !== $p) {
                throw new InvalidArgumentException('Todas las filas de X deben tener el mismo número de columnas.');
            }
        }

        if ($columnas === []) {
            $columnas = array_map(fn (int $i) => 'x'.$i, range(0, $p - 1));
        }

        if (count($columnas) !== $p) {
            throw new InvalidArgumentException('El número de nombres de columna no coincide con X.');
        }

        $medias = [];
        $desviaciones = [];

        for ($j = 0; $j < $p; $j++) {
            $columna = array_map(fn (array $fila) => (float) $fila[$j], $x);
            $medias[$j] = Estadistica::media($columna);
            $desviaciones[$j] = Estadistica::desviacion($columna);

            if ($desviaciones[$j] <= 1e-12) {
                $desviaciones[$j] = 1.0; // columna constante: no aporta, no divide por cero
            }
        }

        $mediaY = Estadistica::media($y);

        // A = ZᵀZ + λI ; b = Zᵀ(y − ȳ)
        $ata = array_fill(0, $p, array_fill(0, $p, 0.0));
        $aty = array_fill(0, $p, 0.0);

        foreach ($x as $i => $fila) {
            $z = [];
            for ($j = 0; $j < $p; $j++) {
                $z[$j] = ((float) $fila[$j] - $medias[$j]) / $desviaciones[$j];
            }

            $yCentrada = (float) $y[$i] - $mediaY;

            for ($a = 0; $a < $p; $a++) {
                $aty[$a] += $z[$a] * $yCentrada;

                for ($b = 0; $b < $p; $b++) {
                    $ata[$a][$b] += $z[$a] * $z[$b];
                }
            }
        }

        for ($j = 0; $j < $p; $j++) {
            $ata[$j][$j] += $lambda;
        }

        $chol = Matriz::cholesky($ata);
        $betaEstandar = Matriz::resolverCholesky($chol, $aty);

        // Restricciones de dominio (p. ej. servicios ≥ 0, personal ≤ 0).
        foreach ($restricciones as $nombre => $signo) {
            $j = array_search($nombre, $columnas, true);

            if ($j === false) {
                continue;
            }

            if ($signo > 0) {
                $betaEstandar[$j] = max(0.0, $betaEstandar[$j]);
            } elseif ($signo < 0) {
                $betaEstandar[$j] = min(0.0, $betaEstandar[$j]);
            }
        }

        // Vuelta a la escala original: β_original = β_estándar / s.
        $beta = [];
        $beta0 = $mediaY;

        for ($j = 0; $j < $p; $j++) {
            $beta[$j] = $betaEstandar[$j] / $desviaciones[$j];
            $beta0 -= $beta[$j] * $medias[$j];
        }

        $modelo = [
            'beta' => $beta,
            'beta0' => $beta0,
            'medias' => $medias,
            'desviaciones' => $desviaciones,
            'se' => array_fill(0, $p, 0.0),
            'columnas' => array_values($columnas),
            'n' => $n,
            'p' => $p,
            'sse' => 0.0,
            'sigma2' => 0.0,
        ];

        $sse = 0.0;
        foreach ($x as $i => $fila) {
            $sse += ((float) $y[$i] - $this->predecir($modelo, $fila)) ** 2;
        }

        $gradosLibertad = $n - $p - 1;
        $sigma2 = $gradosLibertad > 0 ? $sse / $gradosLibertad : 0.0;

        // Errores estándar aproximados (ridge) y devueltos a la escala original.
        $inversa = Matriz::inversaSimetrica($ata);
        $se = [];
        for ($j = 0; $j < $p; $j++) {
            $varianza = max(0.0, $sigma2 * $inversa[$j][$j]);
            $se[$j] = sqrt($varianza) / $desviaciones[$j];
        }

        $modelo['sse'] = $sse;
        $modelo['sigma2'] = $sigma2;
        $modelo['se'] = $se;

        return $modelo;
    }

    /**
     * @param  array<string, mixed>  $modelo
     * @param  array<int, float>  $x
     */
    public function predecir(array $modelo, array $x): float
    {
        $y = (float) $modelo['beta0'];

        foreach ($modelo['beta'] as $j => $beta) {
            $y += $beta * ((float) ($x[$j] ?? 0.0));
        }

        return $y;
    }

    /**
     * @param  array<string, mixed>  $modelo
     * @param  array<int, array<int, float>>  $x
     * @param  array<int, float>  $y
     * @return array{mae: float, rmse: float, r2: float, r2_ajustado: float, mape: float}
     */
    public function evaluar(array $modelo, array $x, array $y): array
    {
        $predicciones = array_map(fn (array $fila) => $this->predecir($modelo, $fila), $x);
        $r2 = Estadistica::r2($y, $predicciones);

        return [
            'mae' => Estadistica::mae($y, $predicciones),
            'rmse' => Estadistica::rmse($y, $predicciones),
            'r2' => $r2,
            'r2_ajustado' => Estadistica::r2Ajustado($r2, (int) $modelo['n'], (int) $modelo['p']),
            'mape' => Estadistica::mape($y, $predicciones),
        ];
    }

    /**
     * Errores absolutos por observación (para bootstrap y comparaciones).
     *
     * @param  array<string, mixed>  $modelo
     * @param  array<int, array<int, float>>  $x
     * @param  array<int, float>  $y
     * @return array<int, float>
     */
    public function erroresAbsolutos(array $modelo, array $x, array $y): array
    {
        $errores = [];

        foreach ($x as $i => $fila) {
            $errores[] = abs((float) $y[$i] - $this->predecir($modelo, $fila));
        }

        return $errores;
    }

    /**
     * Intervalo bootstrap de la mejora relativa del modelo frente a un baseline.
     *
     * @param  array<int, float>  $erroresModelo
     * @param  array<int, float>  $erroresBase
     * @return array{mejora: float, inf: float, sup: float, remuestreos: int}
     */
    public function bootstrapMejora(
        array $erroresModelo,
        array $erroresBase,
        int $semilla,
        int $remuestreos = 1000
    ): array {
        $n = min(count($erroresModelo), count($erroresBase));

        if ($n === 0) {
            return ['mejora' => 0.0, 'inf' => 0.0, 'sup' => 0.0, 'remuestreos' => 0];
        }

        $mediaModelo = Estadistica::media(array_slice($erroresModelo, 0, $n));
        $mediaBase = Estadistica::media(array_slice($erroresBase, 0, $n));
        $punto = $mediaBase > 0 ? 1 - $mediaModelo / $mediaBase : 0.0;

        // RNG local: no altera el estado global de mt_rand (otros seeders y
        // pruebas dependen de él) y mantiene el bootstrap reproducible.
        $estado = $semilla % 2147483648;
        $mejoras = [];

        for ($r = 0; $r < $remuestreos; $r++) {
            $sumaModelo = 0.0;
            $sumaBase = 0.0;

            for ($i = 0; $i < $n; $i++) {
                $estado = (1103515245 * $estado + 12345) % 2147483648;
                $indice = min($n - 1, (int) floor(($estado / 2147483648) * $n));

                $sumaModelo += $erroresModelo[$indice];
                $sumaBase += $erroresBase[$indice];
            }

            $mediaBaseMuestra = $sumaBase / $n;
            $mejoras[] = $mediaBaseMuestra > 0
                ? 1 - ($sumaModelo / $n) / $mediaBaseMuestra
                : 0.0;
        }

        return [
            'mejora' => $punto,
            'inf' => Estadistica::percentil($mejoras, 0.025),
            'sup' => Estadistica::percentil($mejoras, 0.975),
            'remuestreos' => $remuestreos,
        ];
    }
}
