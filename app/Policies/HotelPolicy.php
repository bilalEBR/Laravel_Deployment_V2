<?php

namespace App\Policies;

use App\Models\Hotel;
use App\Models\User;

class HotelPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Hotel $hotel): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role_id === 1; // System admin only
    }

    public function update(User $user, Hotel $hotel): bool
    {
        return $user->role_id === 1 ||
               $user->role_id === 2 ||
               $user->hotel_id === $hotel->id;
    }

    public function delete(User $user, Hotel $hotel): bool
    {
        return $user->role_id === 1 ||
               $user->hotel_id === $hotel->id;
    }

    public function restore(User $user, Hotel $hotel): bool
    {
        return $user->role_id === 1; // System admin only
    }

    public function forceDelete(User $user, Hotel $hotel): bool
    {
        return $user->role_id === 1; // System admin only
    }
}
