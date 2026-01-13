<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Services\PermissionService;

trait HotelScoped
{
    /**
     * Apply hotel scoping to a query
     */
    public function scopeForUserHotel(Builder $query, $user = null): Builder
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return $query->whereRaw('1 = 0'); // Return no results for unauthenticated users
        }

        // Super Admin can see all data
        if (PermissionService::isSuperAdmin($user)) {
            return $query;
        }

        // Customers can see all hotels' public data (menus, etc.)
        if (PermissionService::isCustomer($user)) {
            return $query;
        }

        // All other roles are scoped to their hotel
        if ($user->hotel_id) {
            return $query->where('hotel_id', $user->hotel_id);
        }

        // If user has no hotel_id, return no results
        return $query->whereRaw('1 = 0');
    }

    /**
     * Get the user's hotel ID for scoping
     */
    protected function getUserHotelId($user = null): ?int
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return null;
        }

        // Super Admin has no hotel restrictions
        if (PermissionService::isSuperAdmin($user)) {
            return null;
        }

        return $user->hotel_id;
    }

    /**
     * Check if user can access a specific hotel's data
     */
    protected function canAccessHotelData(int $hotelId, $user = null): bool
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return false;
        }

        return PermissionService::canAccessHotel($user, $hotelId);
    }

    /**
     * Apply hotel scoping to a model query based on user permissions
     */
    protected function applyScopeToQuery(Builder $query, $user = null): Builder
    {
        $user = $user ?: Auth::user();

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        // Super Admin sees everything
        if (PermissionService::isSuperAdmin($user)) {
            return $query;
        }

        // Customers can see public data from all hotels
        if (PermissionService::isCustomer($user)) {
            return $query;
        }

        // Staff members only see their hotel's data
        if ($user->hotel_id) {
            return $query->where('hotel_id', $user->hotel_id);
        }

        return $query->whereRaw('1 = 0');
    }
}