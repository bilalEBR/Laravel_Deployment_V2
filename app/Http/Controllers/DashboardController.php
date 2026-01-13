<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\User;
use App\Models\Order;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Services\PermissionService;
use Exception;

class DashboardController extends Controller
{
    /**
     * Get Super Admin dashboard data
     */
    public function superAdminDashboard()
    {
        try {
            $user = Auth::user();
            
            if (!PermissionService::isSuperAdmin($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access',
                ], 403);
            }

            $data = [
                'system_stats' => $this->getSystemStats(),
                'system_health' => $this->getSystemHealth(),
                'recent_activities' => $this->getRecentActivities(),
            ];

            return response()->json([
                'success' => true,
                'dashboard_data' => $data,
                'timestamp' => now(),
            ], 200);
        } catch (Exception $e) {
            Log::error('Super Admin dashboard error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to load dashboard data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Hotel Admin dashboard data
     */
    public function hotelAdminDashboard()
    {
        try {
            $user = Auth::user();
            
            if (!PermissionService::isHotelAdmin($user) || !$user->hotel_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access or no hotel assigned',
                ], 403);
            }

            $hotelId = $user->hotel_id;
            
            $data = [
                'hotel_stats' => $this->getHotelStats($hotelId),
                'staff_overview' => $this->getStaffOverview($hotelId),
                'menu_overview' => $this->getMenuOverview($hotelId),
                'recent_orders' => $this->getRecentOrders($hotelId),
                'recent_feedback' => $this->getRecentFeedback($hotelId),
            ];

            return response()->json([
                'success' => true,
                'dashboard_data' => $data,
                'hotel_id' => $hotelId,
                'timestamp' => now(),
            ], 200);
        } catch (Exception $e) {
            Log::error('Hotel Admin dashboard error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to load dashboard data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Manager dashboard data
     */
    public function managerDashboard()
    {
        try {
            $user = Auth::user();
            
            if (!PermissionService::isManager($user) || !$user->hotel_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access or no hotel assigned',
                ], 403);
            }

            $hotelId = $user->hotel_id;
            
            $data = [
                'operational_stats' => $this->getOperationalStats($hotelId),
                'staff_performance' => $this->getStaffPerformance($hotelId),
                'daily_orders' => $this->getDailyOrders($hotelId),
                'pending_issues' => $this->getPendingIssues($hotelId),
            ];

            return response()->json([
                'success' => true,
                'dashboard_data' => $data,
                'hotel_id' => $hotelId,
                'timestamp' => now(),
            ], 200);
        } catch (Exception $e) {
            Log::error('Manager dashboard error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to load dashboard data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get role-specific dashboard data based on user role
     */
    public function getRoleDashboard()
    {
        try {
            $user = Auth::user();
            
            if (!$user || !$user->role) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated or role not found',
                ], 401);
            }

            $roleName = $user->role->role_name;

            switch ($roleName) {
                case 'Super Admin':
                    return $this->superAdminDashboard();
                case 'Hotel Admin':
                    return $this->hotelAdminDashboard();
                case 'Manager':
                    return $this->managerDashboard();
                case 'Waiter':
                    return $this->waiterDashboard();
                case 'Kitchen Staff':
                    return $this->kitchenDashboard();
                case 'Cashier':
                    return $this->cashierDashboard();
                case 'Customer':
                    return $this->customerDashboard();
                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Unknown role',
                    ], 400);
            }
        } catch (Exception $e) {
            Log::error('Role dashboard error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to load dashboard data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // Private helper methods for Super Admin
    private function getSystemStats()
    {
        return [
            'total_hotels' => Hotel::count(),
            'active_hotels' => Hotel::where('hotel_status', true)->count(),
            'total_users' => User::count(),
            'users_by_role' => User::join('roles', 'users.role_id', '=', 'roles.role_id')
                ->select('roles.role_name', DB::raw('count(*) as count'))
                ->groupBy('roles.role_name')
                ->get(),
            'most_active_hotels' => Hotel::withCount('users')
                ->orderBy('users_count', 'desc')
                ->limit(5)
                ->get(['hotel_id', 'hotel_name', 'users_count']),
            'recent_registrations' => Hotel::orderBy('created_at', 'desc')
                ->limit(5)
                ->get(['hotel_id', 'hotel_name', 'created_at']),
        ];
    }

    private function getSystemHealth()
    {
        return [
            'database' => $this->checkDatabaseHealth(),
            'hotels' => $this->getHotelHealthStats(),
            'users' => $this->getUserHealthStats(),
            'orders' => $this->getOrderHealthStats(),
            'system_uptime' => $this->getSystemUptime(),
            'api_performance' => $this->getApiPerformance(),
        ];
    }

    private function getRecentActivities()
    {
        return [
            'recent_hotels' => Hotel::orderBy('created_at', 'desc')->limit(5)->get(),
            'recent_users' => User::orderBy('created_at', 'desc')->limit(10)->with('role', 'hotel')->get(),
            'recent_orders' => Order::orderBy('created_at', 'desc')->limit(10)->with('user', 'hotel')->get(),
        ];
    }

    // Private helper methods for Hotel Admin
    private function getHotelStats($hotelId)
    {
        try {
            return [
                'total_staff' => User::where('hotel_id', $hotelId)->where('role_id', '!=', 7)->count(),
                'total_customers' => User::where('role_id', 7)
                    ->whereHas('orders', function($query) use ($hotelId) {
                        $query->where('hotel_id', $hotelId);
                    })->count(),
                'total_menu_categories' => MenuCategory::where('hotel_id', $hotelId)->count(),
                'total_menu_items' => MenuItem::whereHas('category', function($query) use ($hotelId) {
                    $query->where('hotel_id', $hotelId);
                })->count(),
                'total_orders' => Order::where('hotel_id', $hotelId)->count(),
                'total_revenue' => (float) Order::where('hotel_id', $hotelId)
                    ->where('payment_status', 'paid')
                    ->sum('grand_amount'),
                'average_rating' => (float) Feedback::where('hotel_id', $hotelId)->avg('rating') ?: 0,
            ];
        } catch (Exception $e) {
            Log::error('Hotel stats error: ' . $e->getMessage());
            return [
                'total_staff' => 0,
                'total_customers' => 0,
                'total_menu_categories' => 0,
                'total_menu_items' => 0,
                'total_orders' => 0,
                'total_revenue' => 0.0,
                'average_rating' => 0.0,
            ];
        }
    }

    private function getStaffOverview($hotelId)
    {
        try {
            return User::where('hotel_id', $hotelId)
                ->where('role_id', '!=', 7) // Exclude customers
                ->join('roles', 'users.role_id', '=', 'roles.role_id')
                ->select('roles.role_name', DB::raw('count(*) as count'))
                ->groupBy('roles.role_name')
                ->get();
        } catch (Exception $e) {
            Log::error('Staff overview error: ' . $e->getMessage());
            return collect([]); // Return empty collection
        }
    }

    private function getMenuOverview($hotelId)
    {
        try {
            $categories = MenuCategory::where('hotel_id', $hotelId)->count();
            $items = MenuItem::whereHas('category', function($query) use ($hotelId) {
                $query->where('hotel_id', $hotelId);
            })->count();
            
            // Get popular items with proper error handling
            $popularItems = [];
            try {
                $popularItems = MenuItem::whereHas('category', function($query) use ($hotelId) {
                    $query->where('hotel_id', $hotelId);
                })
                ->withCount(['orders' => function($query) {
                    $query->where('order_status', '!=', 'cancelled');
                }])
                ->having('orders_count', '>', 0)
                ->orderBy('orders_count', 'desc')
                ->limit(5)
                ->get(['item_id', 'item_name', 'unit_price'])
                ->map(function($item) {
                    return [
                        'item_id' => $item->item_id,
                        'item_name' => $item->name, // Use the accessor
                        'orders_count' => $item->orders_count,
                    ];
                });
            } catch (Exception $e) {
                Log::warning('Failed to get popular items: ' . $e->getMessage());
                $popularItems = [];
            }
            
            return [
                'categories' => $categories,
                'items' => $items,
                'popular_items' => $popularItems,
            ];
        } catch (Exception $e) {
            Log::error('Menu overview error: ' . $e->getMessage());
            return [
                'categories' => 0,
                'items' => 0,
                'popular_items' => [],
            ];
        }
    }

    private function getRecentOrders($hotelId)
    {
        try {
            return Order::where('hotel_id', $hotelId)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->with(['user:user_id,user_name', 'item:item_id,item_name'])
                ->get(['order_id', 'user_id', 'item_id', 'order_status', 'payment_status', 'grand_amount', 'created_at']);
        } catch (Exception $e) {
            Log::error('Recent orders error: ' . $e->getMessage());
            return collect([]); // Return empty collection
        }
    }

    private function getRecentFeedback($hotelId)
    {
        try {
            return Feedback::where('hotel_id', $hotelId)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->with('user:user_id,user_name')
                ->get(['feedback_id', 'user_id', 'rating', 'comment', 'created_at']);
        } catch (Exception $e) {
            Log::error('Recent feedback error: ' . $e->getMessage());
            return collect([]); // Return empty collection
        }
    }

    // Private helper methods for Manager
    private function getOperationalStats($hotelId)
    {
        return [
            'orders_today' => Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', today())
                ->count(),
            'revenue_today' => Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', today())
                ->where('payment_status', 'paid')
                ->sum('grand_amount'),
            'pending_orders' => Order::where('hotel_id', $hotelId)
                ->whereIn('order_status', ['pending', 'preparing'])
                ->count(),
            'staff_on_duty' => User::where('hotel_id', $hotelId)
                ->whereIn('role_id', [4, 5, 6]) // Waiter, Kitchen, Cashier
                ->where('status', 1)
                ->count(),
        ];
    }

    private function getStaffPerformance($hotelId)
    {
        return User::where('hotel_id', $hotelId)
            ->whereIn('role_id', [4, 5, 6])
            ->with('role')
            ->withCount(['orders' => function($query) {
                $query->whereDate('created_at', today());
            }])
            ->get();
    }

    private function getDailyOrders($hotelId)
    {
        return Order::where('hotel_id', $hotelId)
            ->whereDate('created_at', today())
            ->orderBy('created_at', 'desc')
            ->with(['user', 'item'])
            ->get(['order_id', 'user_id', 'item_id', 'order_status', 'payment_status', 'grand_amount', 'created_at']);
    }

    private function getPendingIssues($hotelId)
    {
        return [
            'pending_orders' => Order::where('hotel_id', $hotelId)
                ->where('order_status', 'pending')
                ->count(),
            'unresolved_feedback' => Feedback::where('hotel_id', $hotelId)
                ->where('status', 'pending')
                ->count(),
        ];
    }

    // Placeholder methods for other roles
    private function waiterDashboard()
    {
        $user = Auth::user();
        $hotelId = $user->hotel_id;
        
        return response()->json([
            'success' => true,
            'dashboard_data' => [
                'my_orders' => Order::where('hotel_id', $hotelId)
                    ->whereDate('created_at', today())
                    ->with(['user', 'item'])
                    ->get(['order_id', 'user_id', 'item_id', 'order_status', 'payment_status', 'grand_amount', 'created_at']),
                'pending_orders' => Order::where('hotel_id', $hotelId)
                    ->where('order_status', 'pending')
                    ->count(),
            ],
            'role' => 'Waiter',
            'timestamp' => now(),
        ], 200);
    }

    private function kitchenDashboard()
    {
        $user = Auth::user();
        $hotelId = $user->hotel_id;
        
        return response()->json([
            'success' => true,
            'dashboard_data' => [
                'orders_to_prepare' => Order::where('hotel_id', $hotelId)
                    ->where('order_status', 'confirmed')
                    ->where('payment_status', 'paid')
                    ->with(['user', 'item'])
                    ->get(['order_id', 'user_id', 'item_id', 'order_status', 'payment_status', 'grand_amount', 'created_at']),
                'preparing_orders' => Order::where('hotel_id', $hotelId)
                    ->where('order_status', 'preparing')
                    ->count(),
            ],
            'role' => 'Kitchen Staff',
            'timestamp' => now(),
        ], 200);
    }

    private function cashierDashboard()
    {
        $user = Auth::user();
        $hotelId = $user->hotel_id;
        
        return response()->json([
            'success' => true,
            'dashboard_data' => [
                'pending_payments' => Order::where('hotel_id', $hotelId)
                    ->where('payment_status', 'pending')
                    ->with(['user', 'item'])
                    ->get(['order_id', 'user_id', 'item_id', 'order_status', 'payment_status', 'grand_amount', 'created_at']),
                'daily_revenue' => Order::where('hotel_id', $hotelId)
                    ->whereDate('created_at', today())
                    ->where('payment_status', 'paid')
                    ->sum('grand_amount'),
            ],
            'role' => 'Cashier',
            'timestamp' => now(),
        ], 200);
    }

    private function customerDashboard()
    {
        $user = Auth::user();
        
        return response()->json([
            'success' => true,
            'dashboard_data' => [
                'my_orders' => Order::where('user_id', $user->user_id)
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
                    ->with(['hotel', 'item'])
                    ->get(['order_id', 'hotel_id', 'item_id', 'order_status', 'payment_status', 'grand_amount', 'created_at']),
                'favorite_hotels' => Hotel::whereHas('orders', function($query) use ($user) {
                    $query->where('user_id', $user->user_id);
                })->withCount(['orders' => function($query) use ($user) {
                    $query->where('user_id', $user->user_id);
                }])->orderBy('orders_count', 'desc')->limit(5)->get(['hotel_id', 'hotel_name']),
            ],
            'role' => 'Customer',
            'timestamp' => now(),
        ], 200);
    }

    // Health check helper methods
    private function checkDatabaseHealth()
    {
        try {
            DB::connection()->getPdo();
            return ['status' => 'healthy', 'message' => 'Database connection successful'];
        } catch (Exception $e) {
            return ['status' => 'unhealthy', 'message' => 'Database connection failed: ' . $e->getMessage()];
        }
    }

    private function getHotelHealthStats()
    {
        return [
            'total' => Hotel::count(),
            'active' => Hotel::where('hotel_status', true)->count(),
            'inactive' => Hotel::where('hotel_status', false)->count(),
        ];
    }

    private function getUserHealthStats()
    {
        return [
            'total' => User::count(),
            'active' => User::where('status', 1)->count(),
            'by_role' => User::join('roles', 'users.role_id', '=', 'roles.role_id')
                ->select('roles.role_name', DB::raw('count(*) as count'))
                ->groupBy('roles.role_name')
                ->pluck('count', 'role_name'),
        ];
    }

    private function getOrderHealthStats()
    {
        return [
            'total' => Order::count(),
            'today' => Order::whereDate('created_at', today())->count(),
            'this_month' => Order::whereMonth('created_at', now()->month)->count(),
        ];
    }

    private function getSystemUptime()
    {
        // This is a placeholder - in a real system you'd track actual uptime
        return [
            'status' => 'running',
            'uptime_hours' => 24 * 30, // Placeholder: 30 days
        ];
    }

    private function getApiPerformance()
    {
        // This is a placeholder - in a real system you'd track actual API metrics
        return [
            'average_response_time' => '150ms',
            'requests_per_minute' => 45,
            'error_rate' => '0.1%',
        ];
    }
}