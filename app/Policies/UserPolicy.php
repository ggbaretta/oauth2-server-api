<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Administradores podem fazer tudo
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->is_admin) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, User $model): bool
    {
        return $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, User $model): bool
    {
        return $user->id === $model->id;
    }

    public function delete(User $user, User $model): bool
    {
        // Usuário não pode deletar a si mesmo
        return $user->id !== $model->id && $user->is_admin;
    }

    public function restore(User $user, User $model): bool
    {
        return $user->is_admin;
    }

    public function forceDelete(User $user, User $model): bool
    {
        return $user->id !== $model->id && $user->is_admin;
    }

    public function viewTrashed(User $user): bool
    {
        return $user->is_admin;
    }
}
