<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role_id, [2,3,4,5]);
    }

    public function view(User $user, Order $order): bool
    {
        return ($user->role_id == 6 && $user->user_id === $order->user_id) ||
               (in_array($user->role_id, [2,3,4,5]) && $user->hotel_id === $order->hotel_id);
    }

    public function create(User $user): bool
    {
        return $user->role_id == 6;
    }

    public function update(User $user, Order $order): bool
    {
        return ($user->role_id == 6 && $user->user_id === $order->user_id) ||
               (in_array($user->role_id, [3,4]) && $user->hotel_id === $order->hotel_id);
    }

    public function delete(User $user, Order $order): bool
    {
        return false; // deletion not allowed
    }

    public function restore(User $user, Order $order): bool
    {
        return false;
    }

    public function forceDelete(User $user, Order $order): bool
    {
        return false;
    }
}
