<?php

namespace App\Policies;

use App\Models\UnidadeMedida;
use App\Models\User;

class UnidadeMedidaPolicy
{
    /**
     * Determine whether the user can view the list of units of measure.
     */
    public function viewAny(User $user): bool
    {
        return $user->ativo;
    }

    /**
     * Determine whether the user can create units of measure.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can update a unit of measure.
     */
    public function update(User $user, UnidadeMedida $unidadeMedida): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can delete a unit of measure.
     */
    public function delete(User $user, UnidadeMedida $unidadeMedida): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }
}
