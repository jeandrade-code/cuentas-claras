<?php

namespace App\Policies;

use App\Models\User;

/**
 * Ingreso adicional: mismas reglas que el resto de recursos del usuario.
 * view / update / delete → solo el dueño (heredado de PoliticaDeDueno).
 * create → cualquier rol no-administrador (estandar, familiar).
 */
class IngresoPolicy extends PoliticaDeDueno
{
    public function create(User $usuario): bool
    {
        return $usuario->rol !== 'administrador';
    }
}