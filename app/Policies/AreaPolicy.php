<?php

namespace App\Policies;

use App\Models\Area;
use App\Models\User;

class AreaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Area $area): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canManageMasterData();
    }

    public function update(User $user, Area $area): bool
    {
        return $user->canManageMasterData();
    }

    public function delete(User $user, Area $area): bool
    {
        return $user->canManageMasterData();
    }
}
