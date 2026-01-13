<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Log;
use Exception;

class UserController extends Controller
{
    /**
     * Login user and return token
     */
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json([
                    'message' => 'The provided credentials are incorrect.',
                ], 401);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Login successful',
                'user' => $user,
                'token' => $token,
                'access_token' => $token,
                'role_id' => $user->role_id,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Login failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get authenticated user profile
     */
    public function profile(Request $request)
    {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        return response()->json(['user' => $user->load('attachment')], 200);
    }


    public function get_profile($id)
{
    // Eager load 'attachment' to get the profile picture
    $user = auth()->user();
    $user = \App\Models\User::with('attachment')->find($id);

    if (!$user) {
        return response()->json(['error' => 'User not found'], 404);
    }

    return response()->json([
        'user' => $user
    ], 200);
}
    /**
     * Logout user (revoke current token)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ], 200);
    }

    /**
     * Display listing of users (hotel scoped for Hotel Admin/Manager)
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Apply hotel scoping
            $query = User::with(['role', 'attachment']);
            
            // Super Admin sees all users, others see only their hotel's users
            if (!PermissionService::isSuperAdmin($user)) {
                if (!$user->hotel_id) {
                    return response()->json([
                        'message' => 'No hotel associated with your account',
                    ], 400);
                }
                $query->where('hotel_id', $user->hotel_id);
            }

            // Filter by role if requested
            if ($request->has('role_id')) {
                $query->where('role_id', $request->role_id);
            }

            // Exclude customers unless specifically requested
            if (!$request->has('include_customers')) {
                $query->where('role_id', '!=', 7); // Exclude customers
            }

            $users = $query->get();

            return response()->json([
                'success' => true,
                'user_count' => $users->count(),
                'users' => $users,
                'hotel_id' => $user->hotel_id,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'User retrieval failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Admin index - Super Admin view all users across all hotels
     */
    public function adminIndex(Request $request)
    {
        try {
            // Use leftJoin to include users without hotels (like Super Admin)
            $query = User::with(['role', 'attachment', 'hotel'])
                ->select('users.*');

            // Filter by hotel if requested
            if ($request->has('hotel_id') && $request->hotel_id !== 'all') {
                $query->where('users.hotel_id', $request->hotel_id);
            }

            // Filter by role if requested
            if ($request->has('role_id') && $request->role_id !== 'all') {
                $query->where('users.role_id', $request->role_id);
            }

            // Get all users without pagination for super admin
            $users = $query->get();

            return response()->json([
                'success' => true,
                'users' => $users,
                'count' => $users->count(),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'User retrieval failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create staff member (Hotel Admin/Manager only)
     */
    public function createStaff(Request $request)
    {
        DB::beginTransaction();
        try {
            $user = Auth::user();
            
            if (!$user->hotel_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hotel associated with your account',
                ], 400);
            }

            $validated = $request->validate([
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:6',
                'user_name' => 'required|string|max:255|unique:users,user_name',
                'phone_number' => 'nullable|string|max:20',
                'role_id' => 'required|exists:roles,role_id|in:3,4,5,6', // Manager, Waiter, Kitchen, Cashier
                'profile_name' => 'required|array',
                'profile_name.first_name' => 'required|string|max:255',
                'profile_name.last_name' => 'required|string|max:255',
                'profile_picture_url' => 'nullable|url',
            ]);

            // Check if user can create this role
            $targetRole = \App\Models\Role::find($validated['role_id']);
            if (!$this->canCreateRole($user, $targetRole)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to create users with this role',
                ], 403);
            }

            $newUser = User::create([
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'user_name' => $validated['user_name'],
                'phone_number' => $validated['phone_number'] ?? '',
                'profile_name' => $validated['profile_name'],
                'hotel_id' => $user->hotel_id, // Force to current user's hotel
                'role_id' => $validated['role_id'],
                'profile_picture_url' => $validated['profile_picture_url'] ?? 
                    'https://ui-avatars.com/api/?name=' . 
                    urlencode($validated['profile_name']['first_name'] . '+' . $validated['profile_name']['last_name']) . 
                    '&size=200',
                'status' => 1,
                'email_verified_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Staff member created successfully',
                'user' => $newUser->load(['role', 'hotel']),
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Staff creation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check if user can create a role
     */
    private function canCreateRole(User $user, $targetRole): bool
    {
        if (!$targetRole) {
            return false;
        }

        // Hotel Admin can create Manager, Waiter, Kitchen Staff, Cashier
        if (PermissionService::isHotelAdmin($user)) {
            return in_array($targetRole->role_id, [3, 4, 5, 6]);
        }

        // Manager can create Waiter, Kitchen Staff, Cashier (not other Managers)
        if (PermissionService::isManager($user)) {
            return in_array($targetRole->role_id, [4, 5, 6]);
        }

        return false;
    }

    /**
     * Store new user
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $validated = $request->validate([
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:6',
                'first_name' => 'nullable|string|max:255',
                'last_name' => 'nullable|string|max:255',
                'user_name' => 'nullable|string|max:255|unique:users,user_name',
                'phone_number' => 'nullable|string|max:20',
                'hotel_id' => 'nullable|exists:hotels,hotel_id',
                'role_id' => 'nullable|exists:roles,role_id',
                'profile_picture_url' => 'nullable|url',
                'status' => 'nullable|in:0,1',
                'profile_name' => 'nullable|array',
            ]);

            $profileName = [
                'first_name' => 'User',
                'last_name' => '',
            ];

            if (!empty($validated['profile_name']) && is_array($validated['profile_name'])) {
                $profileName = [
                    'first_name' => $validated['profile_name']['first_name'] ?? 'User',
                    'last_name' => $validated['profile_name']['last_name'] ?? '',
                ];
            } elseif (!empty($validated['first_name']) || !empty($validated['last_name'])) {
                $profileName = [
                    'first_name' => $validated['first_name'] ?? 'User',
                    'last_name' => $validated['last_name'] ?? '',
                ];
            }

            $user = User::create([
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'user_name' => $validated['user_name'] ?? $validated['email'],
                'phone_number' => $validated['phone_number'] ?? '',
                'profile_name' => $profileName,
                'hotel_id' => $validated['hotel_id'] ?? null,
                'role_id' => $validated['role_id'] ?? 3,
                'profile_picture_url' => $validated['profile_picture_url'] ?? 'https://via.placeholder.com/150',
                'status' => $validated['status'] ?? 1,
                'email_verified_at' => now(),
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            DB::commit();

            return response()->json([
                'message' => 'User registered successfully',
                'user' => $user->load(['role']),
                'token' => $token,
                'access_token' => $token,
                'role_id' => $user->role_id,
                'token_type' => 'Bearer',
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'User registration failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show single user (hotel scoped)
     */
    public function show(Request $request, string $id)
    {
        try {
            $currentUser = Auth::user();
            
            $query = User::where('user_id', $id)->with(['attachment', 'role', 'hotel']);
            
            // Apply hotel scoping
            if (!PermissionService::isSuperAdmin($currentUser)) {
                if (!$currentUser->hotel_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No hotel associated with your account',
                    ], 400);
                }
                $query->where('hotel_id', $currentUser->hotel_id);
            }

            $user = $query->firstOrFail();

            return response()->json([
                'success' => true,
                'user' => $user
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update user (hotel scoped with permission checks)
     */
    public function update(Request $request, string $id)
    {
        DB::beginTransaction();
        try {
            $currentUser = Auth::user();
            
            // Find the user to update with hotel scoping
            $query = User::where('user_id', $id);
            
            if (!PermissionService::isSuperAdmin($currentUser)) {
                if (!$currentUser->hotel_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No hotel associated with your account',
                    ], 400);
                }
                $query->where('hotel_id', $currentUser->hotel_id);
            }

            $user = $query->firstOrFail();

            // Check if current user can manage this user
            if (!PermissionService::canManageUser($currentUser, $user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to manage this user',
                ], 403);
            }

            $validated = $request->validate([
                'user_name' => [
                    'nullable', 'string', 'max:255',
                    'unique:users,user_name,' . $id . ',user_id',
                ],
                'password' => 'nullable|string|min:6',
                'phone_number' => [
                    'nullable', 'string', 'max:20',
                    'unique:users,phone_number,' . $id . ',user_id',
                ],
                'profile_name' => 'nullable|array',
                'profile_name.first_name' => 'nullable|string|max:255',
                'profile_name.last_name' => 'nullable|string|max:255',
                'email' => [
                    'nullable', 'email', 'max:255',
                    'unique:users,email,' . $id . ',user_id',
                ],
                'profile_picture_url' => 'nullable|url',
                'status' => 'nullable|in:0,1',
                'role_id' => 'nullable|exists:roles,role_id',
                'preferences' => 'nullable|array',
                'service_history' => 'nullable|array',
            ]);

            $updateData = array_filter($validated, function($value) {
                return $value !== null;
            });

            // Check role change permission
            if (isset($validated['role_id']) && $validated['role_id'] != $user->role_id) {
                $newRole = \App\Models\Role::find($validated['role_id']);
                if (!$this->canCreateRole($currentUser, $newRole)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You do not have permission to assign this role',
                    ], 403);
                }
            }

            // Update password if provided
            if (!empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            $user->update($updateData);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'user' => $user->load(['attachment', 'role', 'hotel']),
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'User update failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete user (hotel scoped with permission checks)
     */
    public function destroy(Request $request, string $id)
    {
        DB::beginTransaction();
        try {
            $currentUser = Auth::user();
            
            // Find the user to delete with hotel scoping
            $query = User::where('user_id', $id);
            
            if (!PermissionService::isSuperAdmin($currentUser)) {
                if (!$currentUser->hotel_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No hotel associated with your account',
                    ], 400);
                }
                $query->where('hotel_id', $currentUser->hotel_id);
            }

            $user = $query->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Check if current user can manage this user
            if (!PermissionService::canManageUser($currentUser, $user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to delete this user',
                ], 403);
            }

            // Prevent self-deletion
            if ($user->user_id === $currentUser->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot delete your own account',
                ], 400);
            }

            // Delete associated data
            $user->attachment()->delete();
            $user->tokens()->delete(); // Revoke all tokens
            $user->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'User deletion failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all users (Super Admin only)
     */
    public function getAllUsers(Request $request)
    {
        try {
            $currentUser = Auth::user();
            
            // Only Super Admin can access this endpoint
            if (!PermissionService::isSuperAdmin($currentUser)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Super Admin access required.',
                ], 403);
            }

            $query = User::with(['role', 'attachment', 'hotel'])
                ->select('users.*');

            // Filter by hotel if requested
            if ($request->has('hotel_id') && $request->hotel_id !== 'all') {
                $query->where('users.hotel_id', $request->hotel_id);
            }

            // Filter by role if requested
            if ($request->has('role_id') && $request->role_id !== 'all') {
                $query->where('users.role_id', $request->role_id);
            }

            // Exclude customers by default unless specifically requested
            if (!$request->has('include_customers')) {
                $query->where('users.role_id', '!=', 7);
            }

            $users = $query->get();

            return response()->json([
                'success' => true,
                'users' => $users,
                'count' => $users->count(),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve users',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create user (Super Admin only - for creating hotel admins)
     */
    public function createUser(Request $request)
    {
        DB::beginTransaction();
        try {
            $currentUser = Auth::user();
            
            // Only Super Admin can access this endpoint
            if (!PermissionService::isSuperAdmin($currentUser)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Super Admin access required.',
                ], 403);
            }

            $validated = $request->validate([
                'user_name' => 'required|string|max:255|unique:users,user_name',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:6',
                'password_confirmation' => 'required|string|same:password',
                'phone_number' => 'nullable|string|max:20',
                'hotel_id' => 'required|exists:hotels,hotel_id',
                'role_id' => 'required|exists:roles,role_id',
                'user_status' => 'nullable|boolean',
            ]);

            // Create profile name from user_name
            $nameParts = explode(' ', $validated['user_name'], 2);
            $profileName = [
                'first_name' => $nameParts[0] ?? 'User',
                'last_name' => $nameParts[1] ?? '',
            ];

            $user = User::create([
                'user_name' => $validated['user_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone_number' => $validated['phone_number'] ?? '',
                'profile_name' => $profileName,
                'hotel_id' => $validated['hotel_id'],
                'role_id' => $validated['role_id'],
                'status' => $validated['user_status'] ?? true,
                'profile_picture_url' => 'https://ui-avatars.com/api/?name=' . 
                    urlencode($validated['user_name']) . '&size=200',
                'email_verified_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'User created successfully',
                'user' => $user->load(['role', 'hotel']),
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'User creation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update user (Super Admin only)
     */
    public function updateUser(Request $request, string $id)
    {
        DB::beginTransaction();
        try {
            $currentUser = Auth::user();
            
            // Only Super Admin can access this endpoint
            if (!PermissionService::isSuperAdmin($currentUser)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Super Admin access required.',
                ], 403);
            }

            $user = User::findOrFail($id);

            $validated = $request->validate([
                'user_name' => [
                    'nullable', 'string', 'max:255',
                    'unique:users,user_name,' . $id . ',user_id',
                ],
                'email' => [
                    'nullable', 'email', 'max:255',
                    'unique:users,email,' . $id . ',user_id',
                ],
                'password' => 'nullable|string|min:6',
                'password_confirmation' => 'nullable|string|same:password',
                'phone_number' => 'nullable|string|max:20',
                'hotel_id' => 'nullable|exists:hotels,hotel_id',
                'role_id' => 'nullable|exists:roles,role_id',
                'user_status' => 'nullable|boolean',
            ]);

            $updateData = array_filter($validated, function($value, $key) {
                return $value !== null && $key !== 'password_confirmation';
            }, ARRAY_FILTER_USE_BOTH);

            // Update password if provided
            if (!empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            // Update profile name if user_name changed
            if (isset($validated['user_name'])) {
                $nameParts = explode(' ', $validated['user_name'], 2);
                $updateData['profile_name'] = [
                    'first_name' => $nameParts[0] ?? 'User',
                    'last_name' => $nameParts[1] ?? '',
                ];
            }

            // Map user_status to status
            if (isset($validated['user_status'])) {
                $updateData['status'] = $validated['user_status'];
                unset($updateData['user_status']);
            }

            $user->update($updateData);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'user' => $user->load(['role', 'hotel']),
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'User update failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete user (Super Admin only)
     */
    public function deleteUser(Request $request, string $id)
    {
        DB::beginTransaction();
        try {
            $currentUser = Auth::user();
            
            // Only Super Admin can access this endpoint
            if (!PermissionService::isSuperAdmin($currentUser)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Super Admin access required.',
                ], 403);
            }

            $user = User::findOrFail($id);

            // Prevent self-deletion
            if ($user->user_id === $currentUser->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot delete your own account',
                ], 400);
            }

            // Prevent deletion of other Super Admins
            if (PermissionService::isSuperAdmin($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete Super Admin accounts',
                ], 400);
            }

            // Delete associated data
            $user->attachment()->delete();
            $user->tokens()->delete(); // Revoke all tokens
            $user->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'User deletion failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send password reset link
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? response()->json(['message' => __($status)])
            : response()->json(['message' => __($status)], 400);
    }

    /**
     * Reset password
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => __($status)])
            : response()->json(['message' => __($status)], 400);
    }



    

    public function changePassword(Request $request)
{
    $request->validate([
        'current_password' => 'required',
        'new_password' => 'required|min:6|confirmed', // expects new_password_confirmation
    ]);

    $user = $request->user();

    // 1. Check if the current password is correct
    if (!Hash::check($request->current_password, $user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'The current password you entered is incorrect.'
        ], 400);
    }

    // 2. Update to the new password
    $user->password = Hash::make($request->new_password);
    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Password changed successfully!'
    ]);
}



public function updateProfile(Request $request)
{
    $user = $request->user();

    // 1. Validation - Make profile_image NULLABLE (optional)
    $request->validate([
        'user_name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,' . $user->user_id . ',user_id',
        'phone_number' => 'nullable|string',
        'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    try {
        DB::beginTransaction();

        // 2. Update User Text Fields FIRST (This always runs)
        $user->update([
            'user_name' => $request->user_name,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
        ]);

        // 3. Process Image ONLY IF it exists in the request
        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');
            $fileType = $file->getClientMimeType();
            $fileSize = $file->getSize();
            $fileName = time() . '_' . $file->getClientOriginalName();
            
            $file->storeAs('attachments/users', $fileName, 'public');
            $dbPath = 'attachments/users/' . $fileName;

            \App\Models\Attachment::updateOrCreate(
                ['user_id' => $user->user_id, 'attachment_type' => 'profile'],
                [
                    'file_name'    => $fileName,
                    'file_type'    => $fileType,
                    'file_size'    => $fileSize,
                    'file_path'    => $dbPath,
                ]
            );
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Profile Updated successfully!',
            'user' => $user->load('attachment')
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Database Error: ' . $e->getMessage()
        ], 500);
    }
}


}
