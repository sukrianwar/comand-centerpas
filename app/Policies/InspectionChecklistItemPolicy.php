<?php

namespace App\Policies;

use App\Models\InspectionChecklistItem;
use App\Models\User;

class InspectionChecklistItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageMasterData();
    }

    public function create(User $user): bool
    {
        return $user->canManageMasterData();
    }

    public function update(User $user, InspectionChecklistItem $checklistItem): bool
    {
        return $user->canManageMasterData();
    }

    public function delete(User $user, InspectionChecklistItem $checklistItem): bool
    {
        return $user->canManageMasterData();
    }
}
