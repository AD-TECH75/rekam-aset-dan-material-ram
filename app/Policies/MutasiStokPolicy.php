<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\MutasiStok;
use App\Models\User;

class MutasiStokPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Technician);
    }

    public function update(User $user, MutasiStok $mutasi): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, MutasiStok $mutasi): bool
    {
        return $user->isAdmin();
    }
}
