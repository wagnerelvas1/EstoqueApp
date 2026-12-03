<?php

namespace App\Policies;

use App\Models\Categoria;
use App\Models\User;

class CategoriaPolicy
{
    /**
     * Determine whether the user can view categories.
     */
    public function viewAny(User $user): bool
    {
        return $user->ativo;
    }

    /**
     * Determine whether the user can create categories.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can update a category.
     */
    public function update(User $user, Categoria $categoria): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can delete a category.
     */
    public function delete(User $user, Categoria $categoria): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }
}
