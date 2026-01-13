<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\MenuCategoryController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UnitOfMeasurementController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\CitiesController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ImageUploadController;

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Api\ChapaController;
use App\Http\Controllers\Api\ForgotPasswordController;
use App\Mail\OtpMail;
use Illuminate\Support\Facades\Mail;

// Cities Route
Route::get('/cities', [CitiesController::class, 'index']);

// Authentication Routes
Route::post('/login', [AuthController::class, 'signIn']);
Route::post('/register', [AuthController::class, 'register']);

Route::post('/sign-out', [AuthController::class, 'signOut']);
Route::post('/password/forgot', [AuthController::class, 'forgotPassword']);
Route::post('/password/reset', [AuthController::class, 'resetPassword']);
Route::apiResource('/orders', OrderController::class);
// Route::post('/orders', OrderController::class,'store');
// Public hotels list (no authentication required)
Route::get('/hotels/public', [HotelController::class, 'publicList']);
// Public hotel details (no authentication required)
Route::get('/hotels/public/{hotel_id}', [HotelController::class, 'publicShow']);
// Public menu for guests (no authentication required)
Route::get('/public-menu/{hotel_id}', [MenuCategoryController::class, 'guestView']);
// Public feedback routes (no authentication required)
Route::get('/public-feedback', [FeedbackController::class, 'publicFeedback']);
// Public categories route (no authentication required)
Route::get('/public-categories', [MenuCategoryController::class, 'index']);
// Public feedback creation (no authentication required)
Route::post('/public-feedback', [FeedbackController::class, 'store']);
// Public guest order creation (no authentication required)
Route::post('/guest-order', [OrderController::class, 'guestOrder']);
// Public item order counts (no authentication required)
Route::get('/items/order-counts', [OrderController::class, 'getItemOrderCounts']);
// Note: /hotels routes are defined in authenticated middleware to avoid conflicts

 Route::get('/users/{id}/profile', [UserController::class, 'get_profile']);
Route::apiResource('/hotels', HotelController::class)->except(['index', 'show']);
Route::apiResource('/categories', MenuCategoryController::class);
Route::apiResource('/item', MenuItemController::class);
Route::apiResource('/user', UserController::class);
Route::patch('/order/{id}/status', [OrderController::class, 'updateStatus']);
Route::patch('/order/{id}/payment', [OrderController::class, 'updatePayment']);
Route::get('/order/{id}/payment-history', [OrderController::class, 'getPaymentHistory']);
Route::apiResource('/unit_of_measurement', UnitOfMeasurementController::class);


Route::get('/feedback/public', [FeedbackController::class, 'public_feedback']);
Route::get('/hotels/{hotel}/public', [HotelController::class, 'public_menu']);
Route::get('/promotions', [PromotionController::class, 'index']);
Route::get('/hotelss', [HotelController::class, 'index']);
Route::post('/user_order', [OrderController::class, 'user_order']);
Route::get('/my_orders', [OrderController::class, 'getUserOrders']);
Route::get('/menu_items/{id}', [MenuItemController::class, 'show']);
Route::post('/app/forgot-password', [ForgotPasswordController::class, 'sendOtp']);
// Route::post('/app/verify-otp', [ForgotPasswordController::class, 'verifyOtp']);
Route::post('/app/reset-password', [ForgotPasswordController::class, 'resetPassword']);


// Route::post('/forgot-password', [AuthController::class, 'sendOtp']);
// Route::post('/reset-password', [AuthController::class, 'resetPassword']);
// Route::post('/reset-password', [AuthController::class, 'forgotPassword']);

Route::post('/change-password', [UserController::class, 'changePassword']);
Route::post('/update-profile', [UserController::class, 'updateProfile']);

Route::get('/imageloader/{path?}', function ($path = null) {
    // 1. Clean the path: Remove leading slashes and strip "storage/" if it's there
    $path = ltrim($path, '/');
    
    if (Str::startsWith($path, 'storage/')) {
        $path = Str::replaceFirst('storage/', '', $path);
    }

    // 2. Build the full path to the file in storage/app/public
    $filePath = storage_path("app/public/{$path}");

    // 3. Check if file exists
    if (!File::exists($filePath)) {
        abort(404);
    }

    // 4. Get the file content and mime type
    $file = File::get($filePath);
    $type = File::mimeType($filePath);

    // 5. Return the response with explicit CORS headers
    return Response::make($file, 200, [
        "Content-Type" => $type,
        "Access-Control-Allow-Origin" => "*",
        "Access-Control-Allow-Methods" => "GET, OPTIONS",
        "Cache-Control" => "public, max-age=86400", 
    ]);
})->where('path', '.*');



Route::prefix('pay')->group(function () {
    Route::post('/chapa', [PaymentController::class, 'initChapa']);
    Route::get('/chapa/verify/{tx_ref}', [PaymentController::class, 'verifyChapa']);
});



// flutter chapa route setup

Route::post('/mobile_app/pay/chapa', [ChapaController::class, 'initialize']);

// Route for Chapa to verify the payment (Webhook)
Route::get('/mobile_app/pay/chapa/callback/{tx_ref}', [ChapaController::class, 'callback'])->name('chapa.callback');




// ================= AUTHENTICATED ROUTES ================= //


Route::middleware(['auth:sanctum'])->group(function () {
    
    // ---- USER PROFILE & LOGOUT ----
    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::post('/logout', [UserController::class, 'logout']);
    Route::Post('/user', [UserController::class, 'createStaff']);

    // ---- USER'S OWN ORDERS ----
    Route::get('/my-orders', [OrderController::class, 'myOrders']); // Get user's own orders
    Route::get('/my-orders/{id}', [OrderController::class, 'myOrderDetails']); // Get specific order details
    
    // ---- DEBUG ENDPOINT ----
    Route::get('/debug/user', function (Request $request) {
        $user = auth()->user();
        return response()->json([
            'authenticated' => !!$user,
            'user_data' => $user ? [
                'user_id' => $user->user_id,
                'role_id' => $user->role_id,
                'hotel_id' => $user->hotel_id,
                'email' => $user->email,
                'role' => $user->role ? $user->role->role_name : null,
            ] : null,
            'order_count' => $user ? \App\Models\Order::where('user_id', $user->user_id)->count() : 0,
        ]);
    });

    // ---- EMAIL VERIFICATION ----
    Route::get('/email/verify', function (Request $request) {
        return $request->user()->hasVerifiedEmail()
            ? response()->json(['message' => 'Email already verified'], 200)
            : response()->json(['message' => 'Email not verified. Check your email for the verification link.'], 400);
    })->name('verification.notice');

    Route::get('/email/resend', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return response()->json(['message' => 'Verification link sent!'], 200);
    })->middleware('throttle:6,1')->name('verification.send');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();
        return response()->json(['message' => 'Email verified successfully!'], 200);
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    // ================= SUPER ADMIN ONLY ================= //
    // Hotels - specific routes before wildcard {id} routes
    Route::middleware(['permission:hotels.viewAll'])->group(function () {
        Route::get('/hotels/all', [HotelController::class, 'adminIndex']); // Super Admin view all hotels
    });
    
    Route::middleware(['permission:hotels.create'])->group(function () {
        Route::post('/hotels', [HotelController::class, 'store']); // Create hotel
    });
    
    Route::middleware(['permission:hotels.edit'])->group(function () {
        Route::patch('/hotels/{id}', [HotelController::class, 'update']); // Update hotel
    });
    
    Route::middleware(['permission:hotels.delete'])->group(function () {
        Route::delete('/hotels/{id}', [HotelController::class, 'destroy']); // Delete hotel
    });
    
    // Hotels view routes (after /hotels/all to avoid conflict)
    Route::get('/hotels', [HotelController::class, 'index']); // List all hotels
    Route::get('/hotels/{id}', [HotelController::class, 'show']); // View single hotel

    // ================= IMAGE UPLOAD ROUTES ================= //
    
    // Hotel logo upload (Super Admin and Hotel Admin)
    Route::middleware(['permission:hotels.edit'])->group(function () {
        Route::post('/hotels/{id}/logo', [ImageUploadController::class, 'uploadHotelLogo']);
    });
    
    // Menu item photo upload (Hotel Admin and Manager)
    Route::middleware(['permission:items.edit'])->group(function () {
        Route::post('/menu-items/{id}/photo', [ImageUploadController::class, 'uploadFoodPhoto']);
    });

    // ================= HOTEL SCOPED ROUTES ================= //
    Route::middleware(['hotel.scope'])->group(function () {
        
        // Menu Category Management
        Route::middleware(['permission:categories.view'])->group(function () {
            Route::get('/categories', [MenuCategoryController::class, 'index']);
            Route::get('/categories/{id}', [MenuCategoryController::class, 'show']);
        });
        
        Route::middleware(['permission:categories.create'])->group(function () {
            Route::post('/categories', [MenuCategoryController::class, 'store']);
        });
        
        Route::middleware(['permission:categories.edit'])->group(function () {
            Route::patch('/categories/{id}', [MenuCategoryController::class, 'update']);
        });
        
        Route::middleware(['permission:categories.delete'])->group(function () {
            Route::delete('/categories/{id}', [MenuCategoryController::class, 'destroy']);
        });

        // Menu Item Management (protected routes for management)
        // Note: Public viewing routes are defined outside authentication
        
        Route::middleware(['permission:items.view'])->group(function () {
            Route::get('/items', [MenuItemController::class, 'index']);
            Route::get('/items/{id}', [MenuItemController::class, 'show']);
        });
        
        Route::middleware(['permission:items.create'])->group(function () {
            Route::post('/items', [MenuItemController::class, 'store']);
        });
        
        Route::middleware(['permission:items.edit'])->group(function () {
            Route::patch('/items/{id}', [MenuItemController::class, 'update']);
        });
        
        Route::middleware(['permission:items.delete'])->group(function () {
            Route::delete('/items/{id}', [MenuItemController::class, 'destroy']);
        });

        // Order Management
        Route::middleware(['permission:orders.view'])->group(function () {
            Route::get('/orders', [OrderController::class, 'index']);
            Route::get('/orders/{id}', [OrderController::class, 'show']);
        });
        
        Route::middleware(['permission:orders.create'])->group(function () {
            Route::post('/orders', [OrderController::class, 'store']);
        });
        
        Route::middleware(['permission:orders.edit'])->group(function () {
            Route::patch('/orders/{id}', [OrderController::class, 'update']);
        });
        
        // Order status updates are handled through the general update method
        // Route::patch('/orders/{id}/process', [OrderController::class, 'processOrder']);
        // Route::patch('/orders/{id}/complete', [OrderController::class, 'completeOrder']);
        // Route::patch('/orders/{id}/serve', [OrderController::class, 'serveOrder']);

        // Payment Management
        Route::middleware(['permission:payments.handle'])->group(function () {
            Route::patch('/orders/{id}/payment', [OrderController::class, 'updatePayment']);
        });
        
        // Cashier-specific endpoints
        Route::middleware(['permission:payments.view'])->group(function () {
            Route::get('/cashier/payment-stats', [OrderController::class, 'getPaymentStats']);
            Route::get('/cashier/payment-report', [OrderController::class, 'getPaymentReport']);
            Route::get('/orders/{id}/payment-history', [OrderController::class, 'getPaymentHistory']);
        });

        // User Management (Hotel Scoped)
        Route::middleware(['permission:users.viewHotelStaff'])->group(function () {
            Route::get('/users', [UserController::class, 'index']);
            Route::get('/users/{id}', [UserController::class, 'show']);
        });
        
        Route::middleware(['permission:users.create'])->group(function () {
            Route::post('/users/staff', [UserController::class, 'createStaff']);
        });
        
        Route::middleware(['permission:users.edit'])->group(function () {
            Route::patch('/users/{id}', [UserController::class, 'update']);
        });
        
        Route::middleware(['permission:users.delete'])->group(function () {
            Route::delete('/users/{id}', [UserController::class, 'destroy']);
        });

        // Feedback Management
        Route::middleware(['permission:feedback.view'])->group(function () {
            Route::get('/feedback', [FeedbackController::class, 'index']);
            Route::get('/feedback/{id}', [FeedbackController::class, 'show']);
        });
        
        // Feedback Delete (Hotel Admin only)
        Route::middleware(['permission:feedback.view'])->group(function () {
            Route::delete('/feedback/{id}', [FeedbackController::class, 'destroy']);
        });
        
        // Feedback Verification (Hotel Admin only)
        Route::middleware(['permission:feedback.view'])->group(function () {
            Route::patch('/feedback/{id}/verify', [FeedbackController::class, 'verify']);
            Route::patch('/feedback/{id}/unverify', [FeedbackController::class, 'unverify']);
        });

        // Staff Attendance
        Route::middleware(['permission:attendance.view'])->group(function () {
            Route::get('/staff/attendance', [AttendanceController::class, 'index']);
        });

        // Reports
        Route::middleware(['permission:reports.hotel'])->group(function () {
            Route::get('/reports/hotel', [HotelController::class, 'getHotelReports']);
            // Route::get('/reports/orders', [OrderController::class, 'getOrderReports']); // Method not implemented
        });

        // Customer Management Routes (Hotel Scoped)
        Route::middleware(['permission:customers.view'])->group(function () {
            Route::get('/customers', [HotelController::class, 'getCustomers']);
            Route::get('/customers/{user_id}', [HotelController::class, 'getCustomerDetail']);
        });
    });

    // ================= CUSTOMER MANAGEMENT ROUTES (Outside hotel scope) ================= //

    // ================= DASHBOARD ROUTES ================= //
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'getRoleDashboard']);
    Route::get('/dashboard/super-admin', [App\Http\Controllers\DashboardController::class, 'superAdminDashboard']);
    Route::get('/dashboard/hotel-admin', [App\Http\Controllers\DashboardController::class, 'hotelAdminDashboard']);
    Route::get('/dashboard/manager', [App\Http\Controllers\DashboardController::class, 'managerDashboard']);

    // ================= SYSTEM LEVEL ROUTES (Super Admin) ================= //
    Route::middleware(['permission:system.monitor'])->group(function () {
        Route::get('/system/health', [HotelController::class, 'systemHealth']);
        Route::get('/system/stats', [HotelController::class, 'systemStats']);
    });

    Route::middleware(['permission:users.viewAll'])->group(function () {
        Route::get('/admin/users', [UserController::class, 'adminIndex']); // Super Admin view all users
    });

    // ================= SUPER ADMIN USER MANAGEMENT ================= //
    Route::middleware(['permission:users.createHotelAdmin'])->group(function () {
        // Route::get('/users', [UserController::class, 'getAllUsers']); // Super Admin get all users
        Route::get('/admin/users/all', [UserController::class, 'getAllUsers']); // Super Admin get all users
        Route::post('/users', [UserController::class, 'createUser']); // Super Admin create hotel admin
        Route::put('/admin/users/{id}', [UserController::class, 'updateUser']); // Super Admin update user
        Route::delete('/admin/users/{id}', [UserController::class, 'deleteUser']); // Super Admin delete user
    });
});
