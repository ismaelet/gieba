<?php

namespace App\Policies;

use App\Models\User;

class AdminResourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->admin;
    }

    public function view(User $user): bool
    {
        return $user->admin;
    }

    public function create(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function update(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function delete(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function restore(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function forceDelete(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function replicate(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function reorder(User $user): bool
    {
        return $user->isSuperadmin();
    }
}
