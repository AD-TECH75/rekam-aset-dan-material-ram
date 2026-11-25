<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Barang;
use App\Models\User;

class BarangPolicy
{
     public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Technician);
    }

    public function update(User $user, Barang $barang): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Barang $barang): bool
    {
        return $user->isAdmin();
    }
}
