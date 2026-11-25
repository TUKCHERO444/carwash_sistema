<?php

namespace App\Services\IA;

use InvalidArgumentException;

/**
 * Álgebra matricial mínima para los modelos (matrices densas pequeñas).
 *
 * Convención: matriz como array de filas, índices 0-based. Con p ≤ 15 no hace
 * falta una librería externa ni estructuras dispersas.
 */
final class Matriz
{
    /**
     * @return array<int, array<int, float>>
     */
    public static function identidad(int $n, float $valor = 1.0): array
    {
        $matriz = array_fill(0, $n, array_fill(0, $n, 0.0));

        for ($i = 0; $i < $n; $i++) {
            $matriz[$i][$i] = $valor;
        }

        return $matriz;
    }

    /**
     * @param  array<int, array<int, float>>  $a
     * @param  array<int, array<int, float>>  $b
     * @return array<int, array<int, float>>
     */
    public static function multiplicar(array $a, array $b): array
    {
        $filas = count($a);
        $columnas = count($b[0] ?? []);
        $intermedias = count($b);

        $resultado = array_fill(0, $filas, array_fill(0, $columnas, 0.0));

        for ($i = 0; $i < $filas; $i++) {
            for ($k = 0; $k < $intermedias; $k++) {
                $factor = $a[$i][$k] ?? 0.0;

                if ($factor == 0.0) {
                    continue;
                }

                for ($j = 0; $j < $columnas; $j++) {
                    $resultado[$i][$j] += $factor * ($b[$k][$j] ?? 0.0);
                }
            }
        }

        return $resultado;
    }

    /**
     * Producto matriz × vector (el vector se trata como columna).
     *
     * @param  array<int, array<int, float>>  $a
     * @param  array<int, float>  $v
     * @return array<int, float>
     */
    public static function multiplicarVector(array $a, array $v): array
    {
        $resultado = [];

        foreach ($a as $i => $fila) {
            $suma = 0.0;

            foreach ($fila as $j => $valor) {
                $suma += $valor * ($v[$j] ?? 0.0);
            }

            $resultado[$i] = $suma;
        }

        return $resultado;
    }

    /**
     * Descomposición de Cholesky: A = L·Lᵀ.
     *
     * @param  array<int, array<int, float>>  $a  simétrica definida positiva
     * @return array<int, array<int, float>> L triangular inferior
     *
     * @throws InvalidArgumentException si la matriz no es definida positiva
     */
    public static function cholesky(array $a): array
    {
        $n = count($a);
        $l = array_fill(0, $n, array_fill(0, $n, 0.0));

        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j <= $i; $j++) {
                $suma = $a[$i][$j] ?? 0.0;

                for ($k = 0; $k < $j; $k++) {
                    $suma -= $l[$i][$k] * $l[$j][$k];
                }

                if ($i === $j) {
                    if ($suma <= 1e-12) {
                        throw new InvalidArgumentException(
                            'La matriz no es definida positiva: no se puede descomponer con Cholesky.'
                        );
                    }

                    $l[$i][$j] = sqrt($suma);
                } else {
                    $l[$i][$j] = $suma / $l[$j][$j];
                }
            }
        }

        return $l;
    }

    /**
     * Resuelve A·x = b usando la factorización L de Cholesky.
     *
     * @param  array<int, array<int, float>>  $l
     * @param  array<int, float>  $b
     * @return array<int, float>
     */
    public static function resolverCholesky(array $l, array $b): array
    {
        $n = count($l);

        // L·y = b (sustitución hacia adelante).
        $y = array_fill(0, $n, 0.0);
        for ($i = 0; $i < $n; $i++) {
            $suma = $b[$i] ?? 0.0;

            for ($k = 0; $k < $i; $k++) {
                $suma -= $l[$i][$k] * $y[$k];
            }

            $y[$i] = $suma / $l[$i][$i];
        }

        // Lᵀ·x = y (sustitución hacia atrás).
        $x = array_fill(0, $n, 0.0);
        for ($i = $n - 1; $i >= 0; $i--) {
            $suma = $y[$i];

            for ($k = $i + 1; $k < $n; $k++) {
                $suma -= $l[$k][$i] * $x[$k];
            }

            $x[$i] = $suma / $l[$i][$i];
        }

        return $x;
    }

    /**
     * Inversa de una matriz simétrica definida positiva.
     *
     * @param  array<int, array<int, float>>  $a
     * @return array<int, array<int, float>>
     */
    public static function inversaSimetrica(array $a): array
    {
        $l = self::cholesky($a);
        $n = count($a);
        $inversa = array_fill(0, $n, array_fill(0, $n, 0.0));

        for ($columna = 0; $columna < $n; $columna++) {
            $unidad = array_fill(0, $n, 0.0);
            $unidad[$columna] = 1.0;

            $solucion = self::resolverCholesky($l, $unidad);

            for ($fila = 0; $fila < $n; $fila++) {
                $inversa[$fila][$columna] = $solucion[$fila];
            }
        }

        return $inversa;
    }
}
