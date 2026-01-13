<?php

namespace App\Policies;

use App\Models\FeedBack;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FeedBackPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, FeedBack $feedBack): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, FeedBack $feedBack): bool
    { 
        return $user->role_id == 2 && $user->hotel_id === $feedBack->hotel_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, FeedBack $feedBack): bool
    { 
        return $user->role_id == 2 && $user->hotel_id === $feedBack->hotel_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, FeedBack $feedBack): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, FeedBack $feedBack): bool
    {
        return false;
    }
}
