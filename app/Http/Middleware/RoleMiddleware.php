<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Services\PermissionService;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = Auth::user(); // Sanctum loads this via middleware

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

        // Convert user's role to slug: lowercase, underscores
        $userRoleSlug = strtolower(str_replace([' ', '/'], '_', trim($user->role->role_name)));

        // Normalize roles passed in route middleware: lowercase, underscores
        $normalizedRoles = array_map(function ($r) {
            return strtolower(str_replace([' ', '/'], '_', trim($r)));
        }, $roles);

        // Check if user has any of the required roles
        if (!in_array($userRoleSlug, $normalizedRoles)) {
            return response()->json([
                'error' => 'Insufficient permissions',
                'message' => 'You do not have the required role to access this resource.',
                'required_roles' => $roles,
                'user_role' => $user->role->role_name,
                'user_permissions' => PermissionService::getUserPermissions($user)
            ], 403);
        }

        return $next($request);
    }
}
