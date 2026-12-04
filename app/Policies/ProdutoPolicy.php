<?php

namespace App\Policies;

use App\Models\Produto;
use App\Models\User;

class ProdutoPolicy
{
    /**
     * Determine whether the user can browse the product catalog.
     */
    public function viewAny(User $user): bool
    {
        return $user->ativo;
    }

    /**
     * Determine whether the user can view a product 360 ficha.
     */
    public function view(User $user, Produto $produto): bool
    {
        return $user->ativo;
    }

    /**
     * Determine whether the user can register new products.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can update an existing product.
     */
    public function update(User $user, Produto $produto): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can archive (soft-delete) a product.
     */
    public function delete(User $user, Produto $produto): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }

    /**
     * Determine whether the user can restore an archived product.
     */
    public function restore(User $user, Produto $produto): bool
    {
        return $user->isAdmin() || $user->isGestor();
    }
}
