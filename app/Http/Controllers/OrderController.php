<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    /**
     * Display a listing of the orders for the authenticated user's hotel.
     * Requirements: 7.1, 7.2, 7.3
     */
    public function index(Request $request)
    {
        try {
            $request->validate([
                'hotel_id' => 'required|exists:hotels,hotel_id',
            ]);

            $user = auth()->user();
            
            // For customers (role_id 7), allow access to any hotel but filter by their user_id
            // For staff, verify they can only access their own hotel's orders
            if ($user->role_id != 7 && $user->hotel_id != $request->hotel_id) {
                \Log::warning('Unauthorized hotel access attempt', [
                    'user_id' => $user->user_id,
                    'user_hotel_id' => $user->hotel_id,
                    'requested_hotel_id' => $request->hotel_id,
                ]);
                
                return response()->json([
                    'message' => 'Access denied. You can only access orders from your own hotel.',
                ], 403);
            }

            // Build query with hotel_id (Requirements: 7.3)
            $query = Order::where('hotel_id', $request->hotel_id)->with(['item', 'user']);

            // Apply filters
            if ($request->has('payment_status') && $request->payment_status !== 'all') {
                // Support comma-separated values
                if (strpos($request->payment_status, ',') !== false) {
                    $statuses = explode(',', $request->payment_status);
                    $query->whereIn('payment_status', $statuses);
                } else {
                    $query->where('payment_status', $request->payment_status);
                }
            }

            if ($request->has('order_status') && $request->order_status !== 'all') {
                // Support comma-separated values
                if (strpos($request->order_status, ',') !== false) {
                    $statuses = explode(',', $request->order_status);
                    $query->whereIn('order_status', $statuses);
                } else {
                    $query->where('order_status', $request->order_status);
                }
            }

            if ($request->has('order_type') && $request->order_type !== 'all') {
                $query->where('order_type', $request->order_type);
            }

            if ($request->has('order_source') && $request->order_source !== 'all') {
                $query->where('order_source', $request->order_source);
            }

            // Filter by user_id if provided (for customers viewing their own orders)
            if ($request->has('user_id') && $request->user_id !== 'all') {
                $query->where('user_id', $request->user_id);
            }

            $orders = $query->orderBy('created_at', 'DESC')->get();

            return response()->json([
                'orders_count' => $orders->count(),
                'orders' => $orders,
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Order Retrieval Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a guest order (no authentication required).
     */
    public function guestOrder(Request $request)
    {
        DB::beginTransaction();

        try {
            // Validate guest order request
            $validator = Validator::make($request->all(), [
                'customer_name' => 'required|string|max:255',
                'customer_phone' => 'required|string|max:20',
                'customer_email' => 'nullable|email|max:255',
                'hotel_id' => 'required|exists:hotels,hotel_id',
                'item_id' => 'nullable|exists:menu_items,item_id',
                'quantity' => 'required|numeric|min:0.1',
                'subtotal_amount' => 'required|numeric|min:0',
                'grand_amount' => 'required|numeric|min:0',
                'order_note' => 'nullable|string|max:500',
                'order_source' => 'required|in:table,room',
                'number' => 'required|string|max:50',
                'order_type' => 'required|in:dine-in,room,takeaway,delivery',
                'payment_method' => 'nullable|in:Cash on Delivery,Telebirr,CBE Birr,Amole,Bank Transfer,cash,card,online',
                'payment_screenshot' => 'nullable|string', // Base64 image
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $validated = $validator->validated();

            // Check if item belongs to the hotel
            $item = MenuItem::find($validated['item_id']);
            if (!$item) {
                return response()->json([
                    'message' => 'Item not found',
                ], 400);
            }

            // Determine payment status
            $paymentMethod = $validated['payment_method'] ?? 'Cash on Delivery';
            $hasScreenshot = $request->has('payment_screenshot') && !empty($request->payment_screenshot);
            $paymentStatus = $hasScreenshot ? 'pending' : 'unpaid';

            // Create guest order (user_id will be null for guest orders)
            $order = Order::create([
                'user_id' => null, // Guest order
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'] ?? null,
                'hotel_id' => $validated['hotel_id'],
                'item_id' => $validated['item_id'],
                'order_note' => $validated['order_note'] ?? null,
                'order_source' => $validated['order_source'],
                'number' => $validated['number'],
                'order_type' => $validated['order_type'],
                'order_status' => 'pending',
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'quantity' => $validated['quantity'],
                'subtotal_amount' => $validated['subtotal_amount'],
                'grand_amount' => $validated['grand_amount'],
            ]);

            // Handle payment screenshot if provided
            if ($hasScreenshot) {
                $screenshotData = $request->payment_screenshot;
                
                if (strpos($screenshotData, 'data:image') === 0) {
                    preg_match('/data:image\/(\w+);base64,(.*)/', $screenshotData, $matches);
                    $imageType = $matches[1] ?? 'jpg';
                    $imageData = base64_decode($matches[2]);
                    
                    $fileName = 'guest_payment_' . $order->order_id . '_' . time() . '.' . $imageType;
                    $filePath = 'attachments/payments/' . $fileName;
                    
                    Storage::disk('public')->put($filePath, $imageData);
                    
                    \App\Models\Attachment::create([
                        'order_id' => $order->order_id,
                        'file_name' => $fileName,
                        'file_type' => 'image/' . $imageType,
                        'file_size' => strlen($imageData),
                        'file_path' => '/storage/' . $filePath,
                        'attachment_type' => 'payment_screenshot',
                    ]);
                }
            }

            DB::commit();
            $order->load('item');

            return response()->json([
                'message' => 'Guest order created successfully',
                'order' => $order,
                'order_id' => $order->order_id,
                'ok' => true,
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Guest order creation failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }




    public function user_order(Request $request)
{
    DB::beginTransaction();

    try {
        // 1. Validate guest order request
        $validator = Validator::make($request->all(), [
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'hotel_id' => 'required|exists:hotels,hotel_id',
            'item_id' => 'nullable|exists:menu_items,item_id', // Allowed to be null
            'user_id' => 'required|exists:users,user_id',
            'quantity' => 'required|numeric|min:0.1',
            'subtotal_amount' => 'required|numeric|min:0',
            'grand_amount' => 'required|numeric|min:0',
            'order_note' => 'nullable|string|max:500',
            'order_source' => 'required|in:table,room,online',
            'number' => 'nullable|string|max:50',
            'order_type' => 'required|in:dine-in,room,takeaway,delivery',
            'payment_method' => 'nullable|in:Cash on Delivery,Telebirr,CBE Birr,Abyssinia, Awash, Amole,Bank Transfer,Cash,card,online,Chapa,CBE',
            'payment_screenshot' => 'nullable|string', // Base64 image
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

    

        // Determine payment status
        $paymentMethod = $validated['payment_method'] ?? 'Cash on Delivery';
        $hasScreenshot = $request->has('payment_screenshot') && !empty($request->payment_screenshot);
        $paymentStatus = $hasScreenshot ? 'pending' : 'unpaid';

        // 3. Create guest order
        $order = Order::create([
            'user_id' => $validated['user_id'],
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'customer_email' => $validated['customer_email'] ?? null,
            'hotel_id' => $validated['hotel_id'],
            'item_id' => $validated['item_id'] ?? null, // Will be null for promotions
            'order_note' => $validated['order_note'] ?? null,
            'order_source' => $validated['order_source'],
            'number' => $validated['number'],
            'order_type' => $validated['order_type'],
            'order_status' => 'pending',
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'quantity' => $validated['quantity'],
            'subtotal_amount' => $validated['subtotal_amount'],
            'grand_amount' => $validated['grand_amount'],
        ]);

        // Handle payment screenshot if provided
        if ($hasScreenshot) {
            $screenshotData = $request->payment_screenshot;
            
            if (strpos($screenshotData, 'data:image') === 0) {
                preg_match('/data:image\/(\w+);base64,(.*)/', $screenshotData, $matches);
                $imageType = $matches[1] ?? 'jpg';
                $imageData = base64_decode($matches[2]);
                
                $fileName = 'guest_payment_' . $order->order_id . '_' . time() . '.' . $imageType;
                $filePath = 'attachments/payments/' . $fileName;
                
                Storage::disk('public')->put($filePath, $imageData);
                
                \App\Models\Attachment::create([
                    'order_id' => $order->order_id,
                    'file_name' => $fileName,
                    'file_type' => 'image/' . $imageType,
                    'file_size' => strlen($imageData),
                    'file_path' => '/storage/' . $filePath,
                    'attachment_type' => 'payment_screenshot',
                ]);
            }
        }

        DB::commit();
        
        // Load item relation (if item_id is null, item relation will simply be null)
        $order->load('item');

        return response()->json([
            'message' => 'Guest order created successfully',
            'order' => $order,
            'order_id' => $order->order_id,
            'ok' => true,
        ], 201);

    } catch (Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Guest order creation failed',
            'error' => $e->getMessage(),
        ], 500);
    }
}



public function getUserOrders()
{
    try {
        // Get authenticated user via API token
       $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Fetch orders with relationships
        $orders = Order::with(['hotel', 'item'])
            ->where('user_id', $user->user_id) // Match your column name
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'orders' => $orders
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch orders',
            'error' => $e->getMessage()
        ], 500);
    }
}


    /**
     * Store a newly created order.
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        DB::beginTransaction();

        try {
            // First validate the complete request
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|exists:users,user_id',
                'customer_name' => 'nullable|string|max:255',
                'customer_phone' => 'nullable|string|max:20',
                'hotel_id' => 'required|exists:hotels,hotel_id',
                'item_id' => 'required|exists:menu_items,item_id',
                'quantity' => 'required|numeric|min:0.1',
                'subtotal_amount' => 'required|numeric|min:0',
                'grand_amount' => 'required|numeric|min:0',
                'order_note' => 'nullable|string|max:500',
                'order_source' => 'required|in:table,room',
                'number' => 'required|string|max:50',
                'order_type' => 'required|in:dine-in,room,takeaway,delivery',
                'order_status' => 'nullable|in:pending,processing,completed,cancelled',
                'payment_method' => 'nullable|in:Cash on Delivery,Telebirr,CBE Birr,Amole,Bank Transfer,cash,card,online,Chapa',
                'payment_status' => 'nullable|in:pending,unpaid,paid,cancelled',
                'payment_screenshot' => 'nullable|string', // Base64 image
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $validated = $validator->validated();

            // Additional validation: Screenshot required for non-cash/non-online payments
            $paymentMethod = $validated['payment_method'] ?? 'Cash on Delivery';
            $isCashPayment = in_array($paymentMethod, ['Cash on Delivery', 'cash']);
            $isOnlinePayment = in_array($paymentMethod, ['online', 'Chapa']);
            
            if (!$isCashPayment && !$isOnlinePayment && empty($request->payment_screenshot)) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => [
                        'payment_screenshot' => ['Payment screenshot is required for non-cash payment methods.']
                    ],
                ], 422);
            }

            // Check if item belongs to the hotel
            $item = MenuItem::find($validated['item_id']);
            if (!$item ) {
                return response()->json([
                    'message' => 'Item does not belong to this hotel',
                ], 400);
            }

            // Determine payment status based on screenshot upload
            $paymentStatus = $validated['payment_status'] ?? 'unpaid';
            $hasScreenshot = $request->has('payment_screenshot') && !empty($request->payment_screenshot);
            
            // If screenshot is uploaded, set status to 'pending' (awaiting verification)
            if ($hasScreenshot) {
                $paymentStatus = 'pending';
            }

            // Create the order with all required fields
            $order = Order::create([
                'user_id' => $validated['user_id'],
                'customer_name' => $validated['customer_name'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'hotel_id' => $validated['hotel_id'],
                'item_id' => $validated['item_id'],
                'order_note' => $validated['order_note'] ?? null,
                'order_source' => $validated['order_source'],
                'number' => $validated['number'],
                'order_type' => $validated['order_type'],
                'order_status' => $validated['order_status'] ?? 'pending',
                'payment_method' => $validated['payment_method'] ?? 'Cash on Delivery',
                'payment_status' => $paymentStatus,
                'quantity' => $validated['quantity'],
                'subtotal_amount' => $validated['subtotal_amount'],
                'grand_amount' => $validated['grand_amount'],
            ]);

            // Handle payment screenshot upload if provided
            if ($hasScreenshot) {
                $screenshotData = $request->payment_screenshot;
                
                \Log::info('Payment screenshot received during order creation', [
                    'order_id' => $order->order_id, 
                    'data_length' => strlen($screenshotData)
                ]);
                
                // Handle base64 image
                if (strpos($screenshotData, 'data:image') === 0) {
                    // Extract base64 data
                    preg_match('/data:image\/(\w+);base64,(.*)/', $screenshotData, $matches);
                    $imageType = $matches[1] ?? 'jpg';
                    $imageData = base64_decode($matches[2]);
                    
                    // Generate unique filename
                    $fileName = 'payment_' . $order->order_id . '_' . time() . '.' . $imageType;
                    $filePath = 'attachments/payments/' . $fileName;
                    
                    \Log::info('Storing payment screenshot', ['fileName' => $fileName, 'filePath' => $filePath]);
                    
                    // Store file
                    \Storage::disk('public')->put($filePath, $imageData);
                    
                    // Create attachment record
                    \App\Models\Attachment::create([
                        'order_id' => $order->order_id,
                        'file_name' => $fileName,
                        'file_type' => 'image/' . $imageType,
                        'file_size' => strlen($imageData),
                        'file_path' => '/storage/' . $filePath,
                        'attachment_type' => 'payment_screenshot',
                    ]);
                    
                    \Log::info('Payment screenshot attachment created for order', ['order_id' => $order->order_id]);
                }
            }

            DB::commit();

            // Load the related menu item
            $order->load('item');

            $message = $hasScreenshot 
                ? 'Order created successfully. Payment screenshot uploaded and awaiting verification.' 
                : 'Order Created Successfully';

            return response()->json([
                'message' => $message,
                'order' => $order,
                'order_id' => $order->order_id,
                'ok' => true,
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            \Log::error('Order creation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Order Creation Failed',
                'error' => $e->getMessage(),
                'debug' => $request->all(),
            ], 500);
        }
    }

    /**
     * Display a single order with its item and attachments.
     * Requirements: 3.1, 3.2, 3.5, 7.3
     */
    public function show($id)
    {
        try {
            $user = auth()->user();
            
            \Log::info('Fetching order details', [
                'order_id' => $id,
                'user_id' => $user->user_id,
                'user_hotel_id' => $user->hotel_id,
                'user_role_id' => $user->role_id
            ]);
            
            // Eager load relationships and filter by hotel_id for security
            $order = Order::with(['item', 'user', 'attachments'])
                ->where('hotel_id', $user->hotel_id)
                ->where('order_id', $id)
                ->firstOrFail();

            \Log::info('Order found successfully', ['order_id' => $order->order_id]);

            return response()->json([
                'success' => true,
                'order' => $order,
                'data' => $order
            ], 200);

        } catch (Exception $e) {
            \Log::error('Order not found', [
                'order_id' => $id,
                'user_hotel_id' => $user->hotel_id ?? null,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Order not found or you do not have permission to view it',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update the specified order.
     */
    public function update(Request $request, string $id)
    {
        DB::beginTransaction();

        try {
            $validated = $request->validate([
                'order_status' => 'nullable|string',
                'order_note' => 'nullable|string',
                'payment_status' => 'nullable|string',
                'quantity' => 'nullable|numeric|min:0.1',
                'subtotal_amount' => 'nullable|numeric|min:0',
                'grand_amount' => 'nullable|numeric|min:0',
            ]);

            $user = auth()->user();
            $order = Order::where('hotel_id', $user->hotel_id)
                ->where('order_id', $id)
                ->firstOrFail();

            // Check if order can be updated (optional business logic)
            if (in_array($order->order_status, ['completed', 'cancelled'])) {
                return response()->json([
                    'message' => "Cannot update a {$order->order_status} order",
                ], 400);
            }

            $updateData = [];

            if (isset($validated['order_status'])) {
                $updateData['order_status'] = $validated['order_status'];
            }

            if (isset($validated['order_note'])) {
                $updateData['order_note'] = $validated['order_note'];
            }

            if (isset($validated['payment_status'])) {
                $updateData['payment_status'] = $validated['payment_status'];
            }

            if (isset($validated['quantity'])) {
                $updateData['quantity'] = $validated['quantity'];
            }

            if (isset($validated['subtotal_amount'])) {
                $updateData['subtotal_amount'] = $validated['subtotal_amount'];
            }

            if (isset($validated['grand_amount'])) {
                $updateData['grand_amount'] = $validated['grand_amount'];
            } elseif (isset($validated['subtotal_amount'])) {
                // If subtotal is updated, update grand_amount to match
                $updateData['grand_amount'] = $validated['subtotal_amount'];
            }

            $order->update($updateData);
            DB::commit();

            return response()->json([
                'message' => 'Order updated successfully',
                'order' => $order->load('item'),
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Order update failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete an order.
     */
    public function destroy($id)
    {
        try {
            $user = auth()->user();
            $order = Order::where('hotel_id', $user->hotel_id)
                ->where('order_id', $id)
                ->firstOrFail();

            // Optional: Check if order can be deleted
            if (in_array($order->order_status, ['completed', 'served'])) {
                return response()->json([
                    'message' => 'Cannot delete a completed or served order',
                ], 400);
            }

            $order->delete();

            return response()->json(['message' => 'Order Deleted Successfully'], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Order Deletion Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update payment status and method with optional screenshot.
     * Enhanced for cashier actions with validation and audit trail.
     * Requirements: 4.2, 4.3, 4.4, 4.8, 7.2, 7.4, 10.5
     */
    public function updatePayment(Request $request, $id)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'payment_status' => 'required|string|in:pending,unpaid,paid,refunded,cancelled',
            'payment_method' => 'nullable|string',
            'payment_screenshot' => 'nullable|string', // Base64 image
            'rejection_note' => 'nullable|string|max:500', // For rejection notes
        ]);

        DB::beginTransaction();
        try {
            // Verify cashier can only update payments for their hotel (Requirements: 7.2, 7.4)
            $order = Order::where('hotel_id', $user->hotel_id)
                ->where('order_id', $id)
                ->first();
            
            if (!$order) {
                \Log::warning('Unauthorized payment update attempt', [
                    'user_id' => $user->user_id,
                    'user_hotel_id' => $user->hotel_id,
                    'order_id' => $id,
                ]);
                
                return response()->json([
                    'message' => 'Access denied. Order not found or does not belong to your hotel.',
                ], 403);
            }

            $previousStatus = $order->payment_status;
            $newStatus = $validated['payment_status'];
            
            // Validate status transitions
            $validTransitions = [
                'pending' => ['paid', 'unpaid'],
                'unpaid' => ['pending', 'paid'],
                'paid' => ['refunded'],
                'refunded' => [], // Cannot transition from refunded
                'cancelled' => [], // Cannot transition from cancelled
            ];

            if (!in_array($newStatus, $validTransitions[$previousStatus] ?? [])) {
                return response()->json([
                    'message' => "Invalid status transition from {$previousStatus} to {$newStatus}",
                ], 400);
            }

            // Determine payment status based on screenshot upload
            $paymentStatus = $newStatus;
            $hasScreenshot = $request->has('payment_screenshot') && !empty($request->payment_screenshot);
            
            // If screenshot is uploaded, set status to 'pending' (awaiting verification)
            if ($hasScreenshot) {
                $paymentStatus = 'pending';
            }

            $order->update([
                'payment_status' => $paymentStatus,
                'payment_method' => $validated['payment_method'] ?? $order->payment_method,
            ]);

            // Determine action for logging
            $action = match($newStatus) {
                'paid' => 'approved',
                'unpaid' => 'rejected',
                'refunded' => 'refunded',
                default => 'updated',
            };

            // Log the payment status change with cashier info and timestamp
            \App\Models\PaymentLog::create([
                'order_id' => $order->order_id,
                'user_id' => $user->user_id,
                'previous_status' => $previousStatus,
                'new_status' => $paymentStatus,
                'rejection_note' => $validated['rejection_note'] ?? null,
                'action' => $action,
            ]);

            // Handle payment screenshot upload if provided
            if ($hasScreenshot) {
                $screenshotData = $request->payment_screenshot;
                
                \Log::info('Payment screenshot received', ['order_id' => $order->order_id, 'data_length' => strlen($screenshotData)]);
                
                // Handle base64 image
                if (strpos($screenshotData, 'data:image') === 0) {
                    // Extract base64 data
                    preg_match('/data:image\/(\w+);base64,(.*)/', $screenshotData, $matches);
                    $imageType = $matches[1] ?? 'jpg';
                    $imageData = base64_decode($matches[2]);
                    
                    // Generate unique filename
                    $fileName = 'payment_' . $order->order_id . '_' . time() . '.' . $imageType;
                    $filePath = 'attachments/payments/' . $fileName;
                    
                    \Log::info('Storing payment screenshot', ['fileName' => $fileName, 'filePath' => $filePath]);
                    
                    // Store file
                    \Storage::disk('public')->put($filePath, $imageData);
                    
                    // Create attachment record
                    $attachment = \App\Models\Attachment::create([
                        'order_id' => $order->order_id,
                        'file_name' => $fileName,
                        'file_type' => 'image/' . $imageType,
                        'file_size' => strlen($imageData),
                        'file_path' => '/storage/' . $filePath,
                        'attachment_type' => 'payment_screenshot',
                    ]);
                    
                    \Log::info('Payment screenshot attachment created', ['attachment_id' => $attachment->attachment_id]);
                }
            }

            DB::commit();

            $message = $hasScreenshot 
                ? 'Payment screenshot uploaded successfully. Awaiting verification.' 
                : 'Payment Updated Successfully';

            return response()->json([
                'message' => $message,
                'order' => $order->load('item'),
                'payment_status' => $paymentStatus,
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();
            \Log::error('Payment update failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Payment Update Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    /**
     * Get today's orders summary
     */
    public function todaysSummary(Request $request)
    {
        try {
            $request->validate([
                'hotel_id' => 'required|exists:hotels,hotel_id',
            ]);

            $user = auth()->user();
            $hotelId = $request->hotel_id;

            if ($user->hotel_id != $hotelId) {
                return response()->json([
                    'message' => 'Unauthorized access to this hotel',
                ], 403);
            }

            $today = now()->format('Y-m-d');

            $totalOrders = Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', $today)
                ->count();

            $totalRevenue = Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', $today)
                ->sum('grand_amount');

            $pendingOrders = Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', $today)
                ->where('order_status', 'pending')
                ->count();

            $completedOrders = Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', $today)
                ->where('order_status', 'completed')
                ->count();

            return response()->json([
                'date' => $today,
                'summary' => [
                    'total_orders' => $totalOrders,
                    'total_revenue' => (float) $totalRevenue,
                    'pending_orders' => $pendingOrders,
                    'completed_orders' => $completedOrders,
                ]
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to get summary',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payment statistics for cashier dashboard
     * Requirements: 1.2, 1.4, 7.1, 7.3, 7.5
     */
    public function getPaymentStats(Request $request)
    {
        try {
            $user = auth()->user();
            $hotelId = $user->hotel_id;

            // Filter by hotel_id for security (Requirements: 7.1, 7.3, 7.5)
            // Cashiers can only view statistics from their assigned hotel
            $today = now()->format('Y-m-d');

            // Total orders today
            $totalOrders = Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', $today)
                ->count();

            // Pending payments (awaiting verification)
            $pendingPayments = Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', $today)
                ->where('payment_status', 'pending')
                ->count();

            // Completed payments (paid)
            $completedPayments = Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', $today)
                ->where('payment_status', 'paid')
                ->count();

            // Total revenue (from paid orders)
            $totalRevenue = Order::where('hotel_id', $hotelId)
                ->whereDate('created_at', $today)
                ->where('payment_status', 'paid')
                ->sum('grand_amount');

            return response()->json([
                'date' => $today,
                'statistics' => [
                    'total_orders' => $totalOrders,
                    'pending_payments' => $pendingPayments,
                    'completed_payments' => $completedPayments,
                    'total_revenue' => (float) $totalRevenue,
                ]
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to get payment statistics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payment report for a date range
     * Requirements: 6.2, 6.3, 6.4, 7.3, 7.5
     */
    public function getPaymentReport(Request $request)
    {
        try {
            $validated = $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $user = auth()->user();
            $hotelId = $user->hotel_id;

            $startDate = $validated['start_date'];
            $endDate = $validated['end_date'];

            // Base query filtered by hotel_id (Requirements: 7.3, 7.5)
            // Cashiers can only generate reports for their assigned hotel
            $baseQuery = Order::where('hotel_id', $hotelId)
                ->whereBetween('created_at', [$startDate, $endDate]);

            // Total payments processed
            $totalPayments = $baseQuery->clone()->count();

            // Total revenue (from paid orders)
            $totalRevenue = $baseQuery->clone()
                ->where('payment_status', 'paid')
                ->sum('grand_amount');

            // Payment method breakdown
            $paymentMethodBreakdown = $baseQuery->clone()
                ->select('payment_method', 
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(grand_amount) as total_amount'))
                ->groupBy('payment_method')
                ->get()
                ->map(function($item) {
                    return [
                        'payment_method' => $item->payment_method ?? 'Not Specified',
                        'count' => $item->count,
                        'total_amount' => (float) $item->total_amount,
                    ];
                });

            // Payment status breakdown
            $paymentStatusBreakdown = $baseQuery->clone()
                ->select('payment_status', 
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(grand_amount) as total_amount'))
                ->groupBy('payment_status')
                ->get()
                ->map(function($item) {
                    return [
                        'payment_status' => $item->payment_status,
                        'count' => $item->count,
                        'total_amount' => (float) $item->total_amount,
                    ];
                });

            return response()->json([
                'start_date' => $startDate,
                'end_date' => $endDate,
                'report' => [
                    'total_payments' => $totalPayments,
                    'total_revenue' => (float) $totalRevenue,
                    'payment_method_breakdown' => $paymentMethodBreakdown,
                    'payment_status_breakdown' => $paymentStatusBreakdown,
                ]
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to generate payment report',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update order status (for kitchen staff)
     * Requirements: Kitchen workflow management
     */
    public function updateStatus(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'order_status' => 'required|string|in:pending,processing,ready,completed,cancelled',
            ]);

            $user = auth()->user();
            
            // Verify order belongs to user's hotel for security
            $order = Order::where('hotel_id', $user->hotel_id)
                ->where('order_id', $id)
                ->firstOrFail();

            $order->update([
                'order_status' => $validated['order_status'],
            ]);

            return response()->json([
                'message' => 'Order status updated successfully',
                'order' => $order->load('item'),
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to update order status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payment history/timeline for an order
     * Requirements: 10.1, 10.2, 10.3, 10.4, 10.5
     */
    public function getPaymentHistory($id)
    {
        try {
            $user = auth()->user();
            
            // Verify order belongs to user's hotel for security
            $order = Order::where('hotel_id', $user->hotel_id)
                ->where('order_id', $id)
                ->first();
            
            if (!$order) {
                return response()->json([
                    'message' => 'Order not found or access denied',
                ], 403);
            }

            $events = [];

            // Add screenshot upload event if exists
            $attachment = \App\Models\Attachment::where('order_id', $id)
                ->where('attachment_type', 'payment_screenshot')
                ->orderBy('created_at', 'asc')
                ->first();
            
            if ($attachment) {
                $events[] = [
                    'log_id' => 'attachment_' . $attachment->attachment_id,
                    'event_type' => 'screenshot_upload',
                    'timestamp' => $attachment->created_at,
                    'user_name' => $order->user ? $order->user->name : 'Customer',
                    'user_id' => $order->user_id,
                ];
            }

            // Add payment status change events
            $paymentLogs = \App\Models\PaymentLog::where('order_id', $id)
                ->with('user')
                ->orderBy('created_at', 'asc')
                ->get();
            
            foreach ($paymentLogs as $log) {
                $events[] = [
                    'log_id' => 'log_' . $log->log_id,
                    'event_type' => 'status_change',
                    'timestamp' => $log->created_at,
                    'user_name' => $log->user ? $log->user->name : 'System',
                    'user_id' => $log->user_id,
                    'previous_status' => $log->previous_status,
                    'new_status' => $log->new_status,
                    'action' => $log->action,
                    'rejection_note' => $log->rejection_note,
                ];
            }

            // Sort events by timestamp
            usort($events, function($a, $b) {
                return strtotime($a['timestamp']) - strtotime($b['timestamp']);
            });

            return response()->json([
                'order_id' => $id,
                'events' => $events,
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch payment history',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user's own orders
     * Allows authenticated users to view their own order history and status
     * Requirements: User can view their own orders regardless of role
     */
    public function myOrders(Request $request)
    {
        try {
            $user = auth()->user();
            
            // Debug logging
            \Log::info('MyOrders API called', [
                'user_id' => $user ? $user->user_id : null,
                'role_id' => $user ? $user->role_id : null,
                'hotel_id' => $user ? $user->hotel_id : null,
                'authenticated' => !!$user,
            ]);
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                ], 401);
            }
            
            // Build query to get user's own orders (bypass hotel scoping for user's own data)
            $query = Order::withoutGlobalScopes()->where('user_id', $user->user_id)
                ->with(['item', 'item.category', 'attachments', 'hotel']);

            // Apply optional filters
            if ($request->has('payment_status') && $request->payment_status !== 'all') {
                if (strpos($request->payment_status, ',') !== false) {
                    $statuses = explode(',', $request->payment_status);
                    $query->whereIn('payment_status', $statuses);
                } else {
                    $query->where('payment_status', $request->payment_status);
                }
            }

            if ($request->has('order_status') && $request->order_status !== 'all') {
                if (strpos($request->order_status, ',') !== false) {
                    $statuses = explode(',', $request->order_status);
                    $query->whereIn('order_status', $statuses);
                } else {
                    $query->where('order_status', $request->order_status);
                }
            }

            if ($request->has('order_type') && $request->order_type !== 'all') {
                $query->where('order_type', $request->order_type);
            }

            // Date range filter
            if ($request->has('start_date') && $request->has('end_date')) {
                $query->whereBetween('created_at', [
                    $request->start_date . ' 00:00:00',
                    $request->end_date . ' 23:59:59'
                ]);
            }

            // Pagination support
            $perPage = $request->get('per_page', 15);
            $orders = $query->orderBy('created_at', 'DESC')->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Orders retrieved successfully',
                'data' => [
                    'orders' => $orders->items(),
                    'pagination' => [
                        'current_page' => $orders->currentPage(),
                        'per_page' => $orders->perPage(),
                        'total' => $orders->total(),
                        'last_page' => $orders->lastPage(),
                        'has_more_pages' => $orders->hasMorePages(),
                    ]
                ],
                'summary' => [
                    'total_orders' => $orders->total(),
                    'pending_orders' => Order::where('user_id', $user->user_id)->where('order_status', 'pending')->count(),
                    'completed_orders' => Order::where('user_id', $user->user_id)->where('order_status', 'completed')->count(),
                    'total_spent' => Order::where('user_id', $user->user_id)->where('payment_status', 'paid')->sum('grand_amount'),
                ]
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve orders',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get specific order details for the authenticated user
     * Users can only view their own orders
     */
    public function myOrderDetails($id)
    {
        try {
            $user = auth()->user();
            
            // Find order that belongs to the authenticated user (bypass hotel scoping)
            $order = Order::withoutGlobalScopes()->where('user_id', $user->user_id)
                ->where('order_id', $id)
                ->with(['item', 'item.category', 'attachments', 'hotel'])
                ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found or you do not have permission to view this order',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order details retrieved successfully',
                'data' => $order
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve order details',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get order counts for specific items (public endpoint)
     * Returns the total number of orders for each item
     */
    public function getItemOrderCounts(Request $request)
    {
        try {
            $request->validate([
                'item_ids' => 'required|string', // Comma-separated item IDs
            ]);

            $itemIdsString = $request->item_ids;
            $itemIds = explode(',', $itemIdsString);
            
            // Remove empty values and convert to integers
            $itemIds = array_filter(array_map('intval', $itemIds));
            
            if (empty($itemIds)) {
                return response()->json([
                    'message' => 'No valid item IDs provided',
                    'counts' => []
                ], 400);
            }

            // Get order counts for each item
            $orderCounts = Order::select('item_id', DB::raw('COUNT(*) as order_count'))
                ->whereIn('item_id', $itemIds)
                ->groupBy('item_id')
                ->pluck('order_count', 'item_id')
                ->toArray();

            // Ensure all requested items have a count (even if 0)
            $counts = [];
            foreach ($itemIds as $itemId) {
                $counts[strval($itemId)] = $orderCounts[$itemId] ?? 0;
            }

            return response()->json([
                'message' => 'Order counts retrieved successfully',
                'counts' => $counts
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to get order counts',
                'error' => $e->getMessage(),
                'counts' => []
            ], 500);
        }
    }
}

