<?php

namespace App\Policies;

use App\Models\Fornecedor;
use App\Models\User;

class FornecedorPolicy
{
    /**
     * Determine whether the user can list suppliers.
     */
    public function viewAny(User $user): bool
    {
        return $user->ativo;
    }

    /**
     * Determine whether the user can view a supplier profile.
     */
    public function view(User $user, Fornecedor $fornecedor): bool
    {
        return $user->ativo;
    }

    /**
     * Determine whether the user can create suppliers.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can update a supplier.
     */
    public function update(User $user, Fornecedor $fornecedor): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can archive (soft-delete) a supplier.
     */
    public function delete(User $user, Fornecedor $fornecedor): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can restore an archived supplier.
     */
    public function restore(User $user, Fornecedor $fornecedor): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }
}
