<?php

namespace App\Services;

use App\Models\User;

class PermissionService
{
    /**
     * Permission matrix defining what each role can do
     */
    const PERMISSIONS = [
        // Hotel Management
        'hotels.viewAll' => ['Super Admin'],
        'hotels.create' => ['Super Admin'],
        'hotels.edit' => ['Super Admin', 'Hotel Admin'],
        'hotels.delete' => ['Super Admin'],
        'hotels.viewOwn' => ['Hotel Admin', 'Manager', 'Waiter', 'Kitchen Staff', 'Cashier'],

        // User Management
        'users.manage' => ['Hotel Admin', 'Manager'],
        'users.viewAll' => ['Super Admin'],
        'users.viewHotelStaff' => ['Hotel Admin', 'Manager'],
        'users.viewDetail' => ['Hotel Admin', 'Manager'],
        'users.create' => ['Super Admin', 'Hotel Admin', 'Manager'],
        'users.createHotelAdmin' => ['Super Admin'], // Super Admin can create hotel admins
        'users.edit' => ['Super Admin', 'Hotel Admin', 'Manager'],
        'users.delete' => ['Super Admin', 'Hotel Admin'],

        // Menu Management
        'menus.manage' => ['Hotel Admin', 'Manager'],
        'menus.view' => ['Hotel Admin', 'Manager', 'Waiter', 'Kitchen Staff', 'Customer'],
        'menus.create' => ['Hotel Admin', 'Manager'],
        'menus.edit' => ['Hotel Admin', 'Manager'],
        'menus.delete' => ['Hotel Admin', 'Manager'],

        // Menu Categories
        'categories.manage' => ['Hotel Admin', 'Manager'],
        'categories.view' => ['Hotel Admin', 'Manager', 'Waiter', 'Kitchen Staff', 'Customer'],
        'categories.create' => ['Hotel Admin', 'Manager'],
        'categories.edit' => ['Hotel Admin', 'Manager'],
        'categories.delete' => ['Hotel Admin', 'Manager'],

        // Menu Items
        'items.manage' => ['Hotel Admin', 'Manager'],
        'items.view' => ['Hotel Admin', 'Manager', 'Waiter', 'Kitchen Staff', 'Customer'],
        'items.create' => ['Hotel Admin', 'Manager'],
        'items.edit' => ['Hotel Admin', 'Manager'],
        'items.delete' => ['Hotel Admin', 'Manager'],

        // Order Management
        'orders.create' => ['Waiter', 'Customer'],
        'orders.view' => ['Hotel Admin', 'Manager', 'Waiter', 'Kitchen Staff', 'Cashier'],
        'orders.edit' => ['Hotel Admin', 'Manager', 'Waiter'],
        'orders.process' => ['Kitchen Staff'],
        'orders.complete' => ['Kitchen Staff'],
        'orders.serve' => ['Waiter'],
        'orders.cancel' => ['Hotel Admin', 'Manager', 'Waiter'],

        // Payment Management
        'payments.handle' => ['Cashier'],
        'payments.view' => ['Hotel Admin', 'Manager', 'Cashier'],
        'payments.refund' => ['Hotel Admin', 'Manager', 'Cashier'],

        // Feedback Management
        'feedback.view' => ['Hotel Admin', 'Manager'],
        'feedback.create' => ['Customer'],
        'feedback.respond' => ['Hotel Admin', 'Manager'],

        // Customer Management
        'customers.view' => ['Hotel Admin', 'Manager'],
        'customers.viewDetail' => ['Hotel Admin', 'Manager'],

        // Staff Management
        'staff.supervise' => ['Manager'],
        'staff.manage' => ['Hotel Admin'],
        'staff.view' => ['Hotel Admin', 'Manager'],

        // Reports and Analytics
        'reports.view' => ['Super Admin', 'Hotel Admin', 'Manager'],
        'reports.hotel' => ['Hotel Admin', 'Manager'],
        'reports.system' => ['Super Admin'],

        // System Monitoring (Super Admin only)
        'system.monitor' => ['Super Admin'],
        'system.health' => ['Super Admin'],
        'system.logs' => ['Super Admin'],

        // Attendance
        'attendance.view' => ['Hotel Admin', 'Manager'],
        'attendance.manage' => ['Hotel Admin', 'Manager'],

        // Images and Attachments
        'images.upload' => ['Hotel Admin', 'Manager'],
        'images.view' => ['Hotel Admin', 'Manager', 'Waiter', 'Kitchen Staff', 'Customer'],
        'images.delete' => ['Hotel Admin', 'Manager'],
    ];

    /**
     * Check if a user has a specific permission
     */
    public static function hasPermission(User $user, string $permission): bool
    {
        if (!$user || !$user->role) {
            return false;
        }

        $roleName = $user->role->role_name;
        $allowedRoles = self::PERMISSIONS[$permission] ?? [];

        return in_array($roleName, $allowedRoles);
    }

    /**
     * Check if a user has any of the specified permissions
     */
    public static function hasAnyPermission(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::hasPermission($user, $permission)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if a user has all of the specified permissions
     */
    public static function hasAllPermissions(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!self::hasPermission($user, $permission)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get all permissions for a user's role
     */
    public static function getUserPermissions(User $user): array
    {
        if (!$user || !$user->role) {
            return [];
        }

        $roleName = $user->role->role_name;
        $permissions = [];

        foreach (self::PERMISSIONS as $permission => $allowedRoles) {
            if (in_array($roleName, $allowedRoles)) {
                $permissions[] = $permission;
            }
        }

        return $permissions;
    }

    /**
     * Check if user can access data from a specific hotel
     */
    public static function canAccessHotel(User $user, int $hotelId): bool
    {
        if (!$user || !$user->role) {
            return false;
        }

        // Super Admin can access all hotels
        if ($user->role->role_name === 'Super Admin') {
            return true;
        }

        // All other roles can only access their own hotel
        return $user->hotel_id === $hotelId;
    }

    /**
     * Check if user is Super Admin
     */
    public static function isSuperAdmin(User $user): bool
    {
        return $user && $user->role && $user->role->role_name === 'Super Admin';
    }

    /**
     * Check if user is Hotel Admin
     */
    public static function isHotelAdmin(User $user): bool
    {
        return $user && $user->role && $user->role->role_name === 'Hotel Admin';
    }

    /**
     * Check if user is Manager
     */
    public static function isManager(User $user): bool
    {
        return $user && $user->role && $user->role->role_name === 'Manager';
    }

    /**
     * Check if user is Customer
     */
    public static function isCustomer(User $user): bool
    {
        return $user && $user->role && $user->role->role_name === 'Customer';
    }

    /**
     * Get role hierarchy level (lower number = higher authority)
     */
    public static function getRoleLevel(User $user): int
    {
        if (!$user || !$user->role) {
            return 999; // No role = lowest level
        }

        $roleLevels = [
            'Super Admin' => 1,
            'Hotel Admin' => 2,
            'Manager' => 3,
            'Waiter' => 4,
            'Kitchen Staff' => 4,
            'Cashier' => 4,
            'Customer' => 5,
        ];

        return $roleLevels[$user->role->role_name] ?? 999;
    }

    /**
     * Check if user can manage another user (based on role hierarchy)
     */
    public static function canManageUser(User $manager, User $target): bool
    {
        $managerLevel = self::getRoleLevel($manager);
        $targetLevel = self::getRoleLevel($target);

        // Can only manage users with lower authority level
        // And must be in the same hotel (except Super Admin)
        if ($managerLevel >= $targetLevel) {
            return false;
        }

        // Super Admin can manage users in any hotel
        if (self::isSuperAdmin($manager)) {
            return true;
        }

        // Others can only manage users in their own hotel
        return $manager->hotel_id === $target->hotel_id;
    }
}