<?php

namespace App\Support;

/**
 * Límites numéricos que reflejan la precisión de las columnas de la BD.
 *
 * `decimal(10,2)` admite hasta 99 999 999.99 y `decimal(8,2)` hasta
 * 999 999.99. Validar con estos topes evita que MySQL en modo estricto
 * rechace la fila con un error de rango (SQLSTATE 22003).
 */
final class Limites
{
    /** Máximo de una columna decimal(10,2). */
    public const DECIMAL_10_2 = '99999999.99';

    /** Máximo de una columna decimal(8,2). */
    public const DECIMAL_8_2 = '999999.99';
}
