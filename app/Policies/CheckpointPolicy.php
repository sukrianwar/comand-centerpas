<?php

namespace App\Policies;

use App\Models\Checkpoint;
use App\Models\User;

class CheckpointPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Checkpoint $checkpoint): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canManageMasterData();
    }

    public function update(User $user, Checkpoint $checkpoint): bool
    {
        return $user->canManageMasterData();
    }

    public function delete(User $user, Checkpoint $checkpoint): bool
    {
        return $user->canManageMasterData();
    }
}
