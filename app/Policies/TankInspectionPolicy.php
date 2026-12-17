<?php

namespace App\Policies;

use App\Models\TankInspection;
use App\Models\User;

class TankInspectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageMasterData();
    }

    public function view(User $user, TankInspection $tankInspection): bool
    {
        return $user->canManageMasterData() || $user->id === $tankInspection->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function export(User $user): bool
    {
        return $user->canManageMasterData();
    }

    public function resendApproval(User $user): bool
    {
        return $user->canManageMasterData();
    }

    public function manageSettings(User $user): bool
    {
        return $user->canManageMasterData();
    }
}
