<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Services\PermissionService;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $permission  The required permission
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'You must be logged in to access this resource.'
            ], 401);
        }

        if (!$user->role) {
            return response()->json([
                'error' => 'No role assigned',
                'message' => 'Your account does not have a role assigned. Please contact an administrator.'
            ], 403);
        }

        if (!PermissionService::hasPermission($user, $permission)) {
            return response()->json([
                'error' => 'Insufficient permissions',
                'message' => "You do not have permission to perform this action. Required permission: {$permission}",
                'user_role' => $user->role->role_name,
                'user_permissions' => PermissionService::getUserPermissions($user)
            ], 403);
        }

        return $next($request);
    }
}