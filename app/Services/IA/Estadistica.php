<?php

namespace App\Services\IA;

/**
 * Funciones estadísticas básicas usadas por los modelos.
 *
 * Todas devuelven 0.0 ante entradas vacías o degeneradas: nunca NAN ni INF.
 * Es deliberado: un modelo que falla debe degradarse, no romper la vista.
 */
final class Estadistica
{
    public static function media(array $valores): float
    {
        $n = count($valores);

        return $n === 0 ? 0.0 : array_sum($valores) / $n;
    }

    /**
     * Desviación estándar. Por defecto muestral (n−1), que es la que usa
     * la estandarización y el cálculo de intervalos.
     */
    public static function desviacion(array $valores, bool $muestral = true): float
    {
        $n = count($valores);

        if ($n < 2) {
            return 0.0;
        }

        $media = self::media($valores);
        $suma = 0.0;

        foreach ($valores as $valor) {
            $suma += ($valor - $media) ** 2;
        }

        $divisor = $muestral ? $n - 1 : $n;

        return sqrt($suma / $divisor);
    }

    /**
     * Percentil con interpolación lineal (método R-7, el de numpy/Excel).
     *
     * @param  float  $p  entre 0 y 1
     */
    public static function percentil(array $valores, float $p): float
    {
        $n = count($valores);

        if ($n === 0) {
            return 0.0;
        }

        $valores = array_values(array_map('floatval', $valores));
        sort($valores, SORT_NUMERIC);

        if ($n === 1) {
            return $valores[0];
        }

        $p = max(0.0, min(1.0, $p));
        $posicion = ($n - 1) * $p;
        $inferior = (int) floor($posicion);
        $superior = (int) ceil($posicion);

        if ($inferior === $superior) {
            return $valores[$inferior];
        }

        $peso = $posicion - $inferior;

        return $valores[$inferior] * (1 - $peso) + $valores[$superior] * $peso;
    }

    public static function mediana(array $valores): float
    {
        return self::percentil($valores, 0.5);
    }

    public static function mae(array $y, array $yHat): float
    {
        $n = min(count($y), count($yHat));

        if ($n === 0) {
            return 0.0;
        }

        $suma = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $suma += abs($y[$i] - $yHat[$i]);
        }

        return $suma / $n;
    }

    public static function rmse(array $y, array $yHat): float
    {
        $n = min(count($y), count($yHat));

        if ($n === 0) {
            return 0.0;
        }

        $suma = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $suma += ($y[$i] - $yHat[$i]) ** 2;
        }

        return sqrt($suma / $n);
    }

    /**
     * Error porcentual absoluto medio (0-100). Ignora observaciones con y = 0.
     */
    public static function mape(array $y, array $yHat): float
    {
        $n = min(count($y), count($yHat));
        $suma = 0.0;
        $validos = 0;

        for ($i = 0; $i < $n; $i++) {
            if (abs($y[$i]) < 1e-9) {
                continue;
            }

            $suma += abs(($y[$i] - $yHat[$i]) / $y[$i]);
            $validos++;
        }

        return $validos === 0 ? 0.0 : 100 * $suma / $validos;
    }

    /**
     * Coeficiente de determinación. Con varianza nula devuelve 0.
     */
    public static function r2(array $y, array $yHat): float
    {
        $n = min(count($y), count($yHat));

        if ($n === 0) {
            return 0.0;
        }

        $media = self::media($y);
        $sse = 0.0;
        $sst = 0.0;

        for ($i = 0; $i < $n; $i++) {
            $sse += ($y[$i] - $yHat[$i]) ** 2;
            $sst += ($y[$i] - $media) ** 2;
        }

        return $sst < 1e-12 ? 0.0 : 1 - $sse / $sst;
    }

    public static function r2Ajustado(float $r2, int $n, int $p): float
    {
        if ($n <= $p + 1) {
            return 0.0;
        }

        return 1 - (1 - $r2) * ($n - 1) / ($n - $p - 1);
    }
}
