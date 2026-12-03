<?php

namespace App\Support;

/**
 * Normaliza montos en pesos colombianos escritos por una persona.
 *
 * Acepta los formatos que produce la máscara del navegador y los que suele
 * escribir la gente a mano:
 *   "1.000.000", "$ 1.000.000", "1,000,000", "1 000 000", "1000000".
 *
 * Si el texto NO es un entero válido (por ejemplo "12.5x"), se devuelve tal
 * cual para que la regla `integer` de Laravel lo rechace. Así el saneamiento
 * nunca convierte una entrada inválida en un monto válido por accidente.
 */
final class Monto
{
    public static function normalizar(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        $original = trim($valor);
        $sinPeso = trim(str_replace('$', '', $original));

        if ($sinPeso === '') {
            return null;
        }

        if (preg_match('/^-?(?:\d+|\d{1,3}(?:[.,\s]\d{3})+)$/', $sinPeso) === 1) {
            return str_replace(['.', ',', ' '], '', $sinPeso);
        }

        return $original;
    }
}
