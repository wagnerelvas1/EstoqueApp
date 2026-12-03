<?php

namespace App\Policies;

use App\Models\LocalEstoque;
use App\Models\User;

class LocalEstoquePolicy
{
    /**
     * Determine whether the user can view stock locations.
     */
    public function viewAny(User $user): bool
    {
        return $user->ativo;
    }

    /**
     * Determine whether the user can create stock locations.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can update a stock location.
     */
    public function update(User $user, LocalEstoque $localEstoque): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can delete a stock location.
     */
    public function delete(User $user, LocalEstoque $localEstoque): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }
}
