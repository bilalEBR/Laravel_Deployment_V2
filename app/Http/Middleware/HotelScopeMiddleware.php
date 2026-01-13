<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Services\PermissionService;

class HotelScopeMiddleware
{
    /**
     * Handle an incoming request.
     * Ensures users can only access data from their own hotel (except Super Admin)
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string|null  $hotelParam  The route parameter name that contains hotel_id (default: 'hotel_id')
     */
    public function handle(Request $request, Closure $next, ?string $hotelParam = null): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'You must be logged in to access this resource.'
            ], 401);
        }

        // Super Admin can access all hotels
        if (PermissionService::isSuperAdmin($user)) {
            return $next($request);
        }

        // Customers don't have hotel restrictions for viewing menus
        if (PermissionService::isCustomer($user)) {
            return $next($request);
        }

        // For other roles, check hotel scope
        $hotelId = $this->extractHotelId($request, $hotelParam);

        if ($hotelId && !PermissionService::canAccessHotel($user, $hotelId)) {
            return response()->json([
                'error' => 'Access denied',
                'message' => 'You can only access data from your own hotel.',
                'user_hotel_id' => $user->hotel_id,
                'requested_hotel_id' => $hotelId
            ], 403);
        }

        // If no specific hotel ID in request, add user's hotel scope to request
        if (!$hotelId && $user->hotel_id) {
            $request->merge(['scoped_hotel_id' => $user->hotel_id]);
        }

        return $next($request);
    }

    /**
     * Extract hotel ID from request
     */
    private function extractHotelId(Request $request, ?string $hotelParam): ?int
    {
        // Try different ways to get hotel ID from request
        $paramName = $hotelParam ?: 'hotel_id';
        
        // 1. From route parameters
        if ($request->route($paramName)) {
            return (int) $request->route($paramName);
        }

        // 2. From route parameter 'id' if it's a hotel-related route
        if ($request->route('id') && $this->isHotelRoute($request)) {
            return (int) $request->route('id');
        }

        // 3. From request body
        if ($request->has($paramName)) {
            return (int) $request->input($paramName);
        }

        // 4. From query parameters
        if ($request->query($paramName)) {
            return (int) $request->query($paramName);
        }

        // 5. Try to infer from related models in request
        return $this->inferHotelIdFromRequest($request);
    }

    /**
     * Check if this is a hotel-related route
     */
    private function isHotelRoute(Request $request): bool
    {
        $routeName = $request->route()->getName();
        $routeUri = $request->route()->uri();
        
        return str_contains($routeUri, 'hotels') || 
               str_contains($routeName ?? '', 'hotel');
    }

    /**
     * Try to infer hotel ID from related models in the request
     */
    private function inferHotelIdFromRequest(Request $request): ?int
    {
        // For menu categories, menu items, orders, etc., we might need to look up the hotel
        // This is a placeholder for more complex logic if needed
        
        // For now, return null and let the controller handle hotel scoping
        return null;
    }
}