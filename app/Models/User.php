<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\CustomResetPassword;
use App\Traits\HotelScoped;
use App\Services\PermissionService;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HotelScoped;

    protected $table = 'users';
    protected $primaryKey = 'user_id';
    public $incrementing = true;
    protected $keyType = 'int';

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'profile_name' => 'array',
        'status' => 'integer',
        'email_verified_at' => 'datetime',
    ];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_name',
        'email',
        'password',
        'hotel_id',
        'role_id',
        'profile_name',
        'profile_picture_url',
        'phone_number',
        'status',
        'email_verified_at',
        'preferences',
        'service_history',
    ];

    /**
     * Send the password reset notification.
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPassword($token));
    }

    // === RELATIONSHIPS ===

    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'hotel_id', 'hotel_id');
    }

    public function attachment()
    {
        return $this->hasOne(Attachment::class, 'user_id', 'user_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'user_id');
    }

    public function attendanceRecords()
    {
        return $this->hasMany(Attendance::class, 'user_id', 'user_id');
    }

    // === PERMISSION HELPER METHODS ===

    /**
     * Check if user has a specific permission
     */
    public function hasPermission(string $permission): bool
    {
        return PermissionService::hasPermission($this, $permission);
    }

    /**
     * Check if user has any of the specified permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        return PermissionService::hasAnyPermission($this, $permissions);
    }

    /**
     * Check if user has all of the specified permissions
     */
    public function hasAllPermissions(array $permissions): bool
    {
        return PermissionService::hasAllPermissions($this, $permissions);
    }

    /**
     * Get all permissions for this user
     */
    public function getPermissions(): array
    {
        return PermissionService::getUserPermissions($this);
    }

    /**
     * Check if user can access data from a specific hotel
     */
    public function canAccessHotel(int $hotelId): bool
    {
        return PermissionService::canAccessHotel($this, $hotelId);
    }

    /**
     * Check if user is Super Admin
     */
    public function isSuperAdmin(): bool
    {
        return PermissionService::isSuperAdmin($this);
    }

    /**
     * Check if user is Hotel Admin
     */
    public function isHotelAdmin(): bool
    {
        return PermissionService::isHotelAdmin($this);
    }

    /**
     * Check if user is Manager
     */
    public function isManager(): bool
    {
        return PermissionService::isManager($this);
    }

    /**
     * Check if user is Customer
     */
    public function isCustomer(): bool
    {
        return PermissionService::isCustomer($this);
    }

    /**
     * Check if user can manage another user
     */
    public function canManageUser(User $target): bool
    {
        return PermissionService::canManageUser($this, $target);
    }

    /**
     * Get role level (lower number = higher authority)
     */
    public function getRoleLevel(): int
    {
        return PermissionService::getRoleLevel($this);
    }
}
