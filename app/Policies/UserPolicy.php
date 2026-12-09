<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageUsers();
    }

    public function view(User $user, User $petugas): bool
    {
        return $user->canManageUser($petugas);
    }

    public function create(User $user): bool
    {
        return $user->canManageUsers();
    }

    public function update(User $user, User $petugas): bool
    {
        return $user->canManageUser($petugas);
    }

    public function delete(User $user, User $petugas): bool
    {
        return $user->canManageUser($petugas);
    }

    public function toggleStatus(User $user, User $petugas): bool
    {
        return $user->canManageUser($petugas);
    }
}
