<?php

namespace App\Services;

use App\Models\Ingreso;
use App\Models\User;
use Carbon\Carbon;

/**
 * Centraliza el cálculo del INGRESO TOTAL del mes.
 *
 * REGLA (decisión 2026-11-18):
 *   ingreso_total_mes = users.ingreso_mensual + SUM(ingresos del mes)
 *
 * TODOS los consumidores (Dashboard, Informe, Comandos, Exportaciones)
 * deben pasar por aquí. Así nunca se desincroniza la lógica.
 */
class ServicioIngresos
{
    /** Suma de ingresos ADICIONALES del mes. */
    public function adicionalesDelMes(User $usuario, Carbon $fecha): int
    {
        return (int) Ingreso::delUsuario((int) $usuario->id)
            ->delPeriodo($fecha->year, $fecha->month)
            ->sum('monto');
    }

    /** Ingreso TOTAL del mes (base + adicionales). */
    public function ingresoTotalDelMes(User $usuario, Carbon $fecha): int
    {
        return (int) ($usuario->ingreso_mensual ?? 0)
            + $this->adicionalesDelMes($usuario, $fecha);
    }

    /**
     * Desglose listo para vistas detalladas.
     *
     * @return array{base:int, adicionales:int, total:int}
     */
    public function desgloseDelMes(User $usuario, Carbon $fecha): array
    {
        $base = (int) ($usuario->ingreso_mensual ?? 0);
        $adicionales = $this->adicionalesDelMes($usuario, $fecha);

        return [
            'base'        => $base,
            'adicionales' => $adicionales,
            'total'       => $base + $adicionales,
        ];
    }
}