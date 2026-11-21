<?php

namespace App\Policies;

use App\Models\AporteMeta;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Reglas de los aportes de una meta.
 *   - view: cualquier participante ACEPTADO de la meta puede ver el historial completo
 *     (quién aportó y cuánto). El administrador nunca (before de PoliticaDeDueno).
 *   - update / delete: nadie. Un aporte es historial: no se edita ni se borra.
 */
class AporteMetaPolicy extends PoliticaDeDueno
{
    public function view(User $usuario, Model $modelo): bool
    {
        return $modelo instanceof AporteMeta
            && $modelo->meta->esParticipante($usuario);
    }

    public function update(User $usuario, Model $modelo): bool
    {
        return false;
    }

    public function delete(User $usuario, Model $modelo): bool
    {
        return false;
    }
}
