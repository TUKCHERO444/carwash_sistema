<?php

namespace Tests\Unit\Ia;

use App\Services\IA\Matriz;
use InvalidArgumentException;
use Tests\TestCase;

class MatrizTest extends TestCase
{
    public function test_cholesky_reconstruye_la_matriz(): void
    {
        $a = [
            [4.0, 2.0],
            [2.0, 3.0],
        ];

        $l = Matriz::cholesky($a);
        $reconstruida = Matriz::multiplicar($l, $this->transponer($l));

        $this->assertEqualsWithDelta(4.0, $reconstruida[0][0], 1e-9);
        $this->assertEqualsWithDelta(2.0, $reconstruida[0][1], 1e-9);
        $this->assertEqualsWithDelta(2.0, $reconstruida[1][0], 1e-9);
        $this->assertEqualsWithDelta(3.0, $reconstruida[1][1], 1e-9);
    }

    public function test_resuelve_un_sistema_lineal(): void
    {
        $a = [
            [4.0, 2.0],
            [2.0, 3.0],
        ];
        $b = [1.0, 2.0];

        $x = Matriz::resolverCholesky(Matriz::cholesky($a), $b);

        // A·x debe reproducir b.
        $comprobacion = Matriz::multiplicarVector($a, $x);

        $this->assertEqualsWithDelta(1.0, $comprobacion[0], 1e-9);
        $this->assertEqualsWithDelta(2.0, $comprobacion[1], 1e-9);
    }

    public function test_inversa_de_una_matriz_definida_positiva(): void
    {
        $a = [
            [4.0, 2.0],
            [2.0, 3.0],
        ];

        $inversa = Matriz::inversaSimetrica($a);
        $identidad = Matriz::multiplicar($a, $inversa);

        $this->assertEqualsWithDelta(1.0, $identidad[0][0], 1e-9);
        $this->assertEqualsWithDelta(0.0, $identidad[0][1], 1e-9);
        $this->assertEqualsWithDelta(0.0, $identidad[1][0], 1e-9);
        $this->assertEqualsWithDelta(1.0, $identidad[1][1], 1e-9);
    }

    public function test_rechaza_matriz_que_no_es_definida_positiva(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Matriz::cholesky([
            [1.0, 2.0],
            [2.0, 1.0],
        ]);
    }

    public function test_multiplicacion_conocida(): void
    {
        $resultado = Matriz::multiplicar(
            [[1.0, 2.0], [3.0, 4.0]],
            [[5.0, 6.0], [7.0, 8.0]]
        );

        $this->assertSame([[19.0, 22.0], [43.0, 50.0]], $resultado);
    }

    public function test_identidad(): void
    {
        $this->assertSame(
            [[1.0, 0.0], [0.0, 1.0]],
            Matriz::identidad(2)
        );
    }

    /**
     * @param  array<int, array<int, float>>  $matriz
     * @return array<int, array<int, float>>
     */
    private function transponer(array $matriz): array
    {
        $filas = count($matriz);
        $columnas = count($matriz[0]);

        $transpuesta = array_fill(0, $columnas, array_fill(0, $filas, 0.0));

        for ($i = 0; $i < $filas; $i++) {
            for ($j = 0; $j < $columnas; $j++) {
                $transpuesta[$j][$i] = $matriz[$i][$j];
            }
        }

        return $transpuesta;
    }
}
