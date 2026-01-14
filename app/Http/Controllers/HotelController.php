<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Attachment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Services\PermissionService;
use Exception;

class HotelController extends Controller
{
    /**
     * Public list of active hotels (for registration - no auth required)
     */
    public function publicList()
    {
        try {
            $hotels = Hotel::where('hotel_status', 1)
                ->select(['hotel_id', 'hotel_name', 'star_level', 'hotel_addressline1', 'city_id', 'logo_url', 'latitude', 'longitude'])
                ->with(['attachments', 'cities'])
                ->get();
            
            return response()->json([
                'success' => true,
                'hotels' => $hotels,
                'data' => $hotels,
            ], 200);
        } catch (Exception $e) {
            Log::error('Public hotels fetch error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch hotels',
            ], 500);
        }
    }



     function public_menu($id) 
    {
    try {
        // STEP 1: Find the hotel first. 
        // If $id is invalid, findOrFail throws a 404 (handled by Laravel or catch block)
        $hotel = Hotel::findOrFail($id);

        // STEP 2: Check Status
        if ($hotel->hotel_status != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Hotel is not currently active for public viewing.'
            ], 403); 
        }
        
        // STEP 3: Eager Load relationships
        // IMPORTANT: Ensure the strings below EXACTLY match the function names in your Models
        $hotel->load([
            'attachments', 
            'cities',     
            
            // Check your Hotel.php: is the function named 'catagory' or 'categories'?
            'catagory' => function ($query) { 
                $query->where('is_category_active', 1) 
                    // ->orderBy('display_order')
                    ->with([
                        // Check your MenuCategory.php: is the function named 'menuitems'?
                        'menuitems' => function ($q) {
                            $q->where('item_status', 1) 
                                // ->orderBy('display_order')
                                //  FIX: This MUST be an array containing all relationships
                                ->with([
                                    'attachment', // First relationship (no constraints)
                                    'feedback' => function ($feedbackQuery) { // Second relationship (with constraints)
                                        $feedbackQuery->where('is_verified', true);
                                    }
                                ]);
                        }
                    ]);
            },
            'feedback', 
        ]);
        
        return response()->json([
            'success' => true,
            'data' => $hotel,
        ], 200);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Hotel not found',
        ], 404);
    } catch (Exception $e) {
        Log::error("Public Menu fetch error for ID {$id}: " . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'Failed to retrieve public menu data',
            'error' => $e->getMessage(), // Helpful for debugging
        ], 500);
    }
}



    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $hotels =Hotel::where('hotel_status', 1)
            ->withCount('users')->with(['attachments', 'cities'])->get();
            
            return response()->json([
                'success' => true,
                'hotel_count' => $hotels->count(),
                'hotels' => $hotels,
                'data' => $hotels,
            ], 200);
        } catch (Exception $e) {
            Log::error('Hotels fetch error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch hotels',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Convert empty strings to null for optional numeric fields
        $input = $request->all();
        if (isset($input['star_level']) && $input['star_level'] === '') $input['star_level'] = null;
        if (isset($input['latitude']) && $input['latitude'] === '') $input['latitude'] = null;
        if (isset($input['longitude']) && $input['longitude'] === '') $input['longitude'] = null;

        // Handle JSON strings from multipart/form-data
        if (isset($input['hotel_name']) && is_string($input['hotel_name'])) {
            $decoded = json_decode($input['hotel_name'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $input['hotel_name'] = $decoded;
            }
        }
        if (isset($input['hotel_description']) && is_string($input['hotel_description'])) {
            $decoded = json_decode($input['hotel_description'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $input['hotel_description'] = $decoded;
            }
        }

        $validator = \Illuminate\Support\Facades\Validator::make($input, [
            'hotel_name' => 'required|array',
            'hotel_name.en' => 'required|string|max:255',
            'star_level' => 'nullable|numeric|min:1|max:5',
            'contact_number' => 'required|string|regex:/^\+?[0-9]{10,15}$/',
            'email' => 'nullable|string|email',
            'website_url' => 'nullable|url',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'hotel_addressline1' => 'required|string|max:255',
            'city_id' => 'required|exists:cities,city_id',
            'hotel_description' => 'nullable|array',
            'hotel_description.en' => 'nullable|string|max:1000',
            'hotel_status' => 'required|boolean',
            'logo' => 'nullable|string',
            'logo_file' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:5120',
            'create_admin' => 'nullable|boolean',
            'admin_user_name' => 'required_if:create_admin,true|string|max:255|unique:users,user_name',
            'admin_email' => 'required_if:create_admin,true|email|max:255|unique:users,email',
            'admin_password' => 'required_if:create_admin,true|string|min:6',
            'admin_first_name' => 'required_if:create_admin,true|string|max:255',
            'admin_last_name' => 'required_if:create_admin,true|string|max:255',
            'admin_phone_number' => 'nullable|string|regex:/^\+?[0-9]{10,15}$/',
            'admin_user_name' => 'required_if:create_admin,true|string|max:255|unique:users,user_name',
'admin_email' => 'required_if:create_admin,true|email|max:255|unique:users,email',
'admin_password' => 'required_if:create_admin,true|string|min:6',
'admin_first_name' => 'required_if:create_admin,true|string|max:255',
'admin_last_name' => 'required_if:create_admin,true|string|max:255', 
'admin_phone_number' => 'nullable|string|regex:/^\+?[0-9]{10,15}$/',

        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            DB::beginTransaction();

            // Create hotel
            $hotel = Hotel::create([
                'hotel_name' => $validated['hotel_name'],
                'star_level' => $validated['star_level'] ?? null,
                'contact_number' => $validated['contact_number'],
                'email' => $validated['email'] ?? null,
                'website_url' => $validated['website_url'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'hotel_addressline1' => $validated['hotel_addressline1'],
                'city_id' => $validated['city_id'],
                'hotel_description' => $validated['hotel_description'] ?? null,
                'hotel_status' => $validated['hotel_status'],
            ]);

            // Handle logo upload
            $logoPath = null;
            $logoFileName = 'default-hotel-logo.jpg';
            $logoFileType = 'image/jpeg';
            $logoFileSize = 1024;

            if ($request->hasFile('logo_file')) {
                // Handle file upload
                $file = $request->file('logo_file');
                $logoFileName = 'hotel_logo_' . $hotel->hotel_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $logoPath = $file->storeAs('attachments/hotels', $logoFileName, 'public');
                $logoFileType = $file->getMimeType();
                $logoFileSize = $file->getSize();
            } elseif ($request->has('logo') && !empty($validated['logo'])) {
                // Handle base64 upload
                $base64Image = $validated['logo'];
                
                // Extract base64 data
                if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
                    $base64Image = substr($base64Image, strpos($base64Image, ',') + 1);
                    $type = strtolower($type[1]); // jpg, png, gif, webp
                    
                    // Validate image type
                    if (!in_array($type, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                        throw new Exception('Invalid image type');
                    }
                    
                    $base64Image = base64_decode($base64Image);
                    
                    if ($base64Image === false) {
                        throw new Exception('Base64 decode failed');
                    }
                    
                    // Generate filename
                    $logoFileName = 'hotel_logo_' . $hotel->hotel_id . '_' . time() . '.' . $type;
                    $logoPath = 'attachments/hotels/' . $logoFileName;
                    
                    // Store the file
                    \Illuminate\Support\Facades\Storage::disk('public')->put($logoPath, $base64Image);
                    
                    $logoFileType = 'image/' . $type;
                    $logoFileSize = strlen($base64Image);
                }
            }

            // Create hotel logo attachment
            \Log::info('Creating hotel logo attachment', [
                'hotel_id' => $hotel->hotel_id,
                'file_name' => $logoFileName,
                'file_path' => $logoPath ? '/storage/' . $logoPath : '/storage/attachments/hotels/default-hotel-logo.jpg'
            ]);
            
            $attachment = Attachment::create([
                'hotel_id' => $hotel->hotel_id,
                'user_id' => null,
                'item_id' => null,
                'file_name' => $logoFileName,
                'file_type' => $logoFileType,
                'file_size' => $logoFileSize,
                'file_path' => $logoPath ? '/storage/' . $logoPath : '/storage/attachments/hotels/default-hotel-logo.jpg',
                'attachment_type' => 'logo',
            ]);
            
            \Log::info('Hotel logo attachment created', ['attachment_id' => $attachment->attachment_id]);

            $hotelAdmin = null;

            // Create Hotel Admin if requested
            if ($request->has('create_admin') && $request->create_admin) {
                
                $profileName = [
                    'first_name' => $validated['admin_first_name'] ?? 'Hotel',
                    'last_name' => $validated['admin_last_name'] ?? 'Admin',
                ];

                $hotelAdmin = User::create([
                    'user_name' => $validated['admin_user_name'],
                    'email' => $validated['admin_email'],
                    'password' => \Illuminate\Support\Facades\Hash::make($validated['admin_password']),
                    'hotel_id' => $hotel->hotel_id,
                    'role_id' => 2, // Hotel Admin role
                    'profile_name' => $profileName,
                    'phone_number' => $validated['admin_phone_number'] ?? '',
                    'profile_picture_url' => 'https://ui-avatars.com/api/?name=' . 
                        urlencode(($validated['admin_first_name'] ?? 'Hotel') . '+' . ($validated['admin_last_name'] ?? 'Admin')) . 
                        '&size=200',
                    'status' => 1,
                    'email_verified_at' => now(),
                ]);

                // Create attachment for Hotel Admin
                Attachment::create([
                    'hotel_id' => $hotel->hotel_id,
                    'user_id' => $hotelAdmin->user_id,
                    'item_id' => null,
                    'file_name' => 'avatar.jpg',
                    'file_type' => 'image/jpeg',
                    'file_size' => 1024,
                    'file_path' => '/avatars/default.jpg',
                    'attachment_type' => 'profile',
                ]);

                Log::info('Hotel Admin created successfully', [
                    'hotel_id' => $hotel->hotel_id,
                    'admin_id' => $hotelAdmin->user_id,
                    'admin_email' => $hotelAdmin->email
                ]);
            }

            DB::commit();

            //----call notification
            $this->sendNewHotelNotification($hotel);

            $response = [
                'success' => true,
                'message' => 'Hotel registered successfully',
                'hotel' => $hotel->load('attachments'),
                'hotel_id' => $hotel->hotel_id,
                'data' => $hotel->load('attachments'),
            ];

            if ($hotelAdmin) {
                $response['admin_created'] = true;
                $response['admin'] = $hotelAdmin->load(['role', 'attachment']);
                $response['message'] = 'Hotel and Hotel Admin registered successfully';
            }

            return response()->json($response, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            Log::error('Hotel validation failed', [
                'errors' => $e->errors(),
                'input' => $request->all()
            ]);
            // Validation errors should return 422
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error('Hotel database error: ' . $e->getMessage());
            
            // Handle specific database constraint violations
            if ($e->getCode() === '23000') {
                if (str_contains($e->getMessage(), 'hotels_contact_number_unique')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Contact number already exists. Please use a different contact number.',
                        'error' => 'Duplicate contact number',
                    ], 422);
                }
                if (str_contains($e->getMessage(), 'hotels_email_unique')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Email address already exists. Please use a different email address.',
                        'error' => 'Duplicate email',
                    ], 422);
                }
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Database error occurred while creating hotel',
                'error' => $e->getMessage(),
            ], 500);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Hotel creation error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Hotel Registration Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


// //--firebase notification

// $serverKey = 'YOUR_FIREBASE_SERVER_KEY'; // You get this from Cloud Messaging settings

// Http::withHeaders([
//     'Authorization' => 'key=' . $serverKey,
//     'Content-Type'  => 'application/json',
// ])->post('https://fcm.googleapis.com/fcm/send', [
//     'to' => '/topics/hotels', // This matches the topic in Flutter!
//     'notification' => [
//         'title' => 'New Hotel!',
//         'body' => 'Check out ' . $hotel->name,
//         'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
//     ],
// ]);

// // ----notification ENDED


    /**
     * Public hotel details (no authentication required)
     */
    public function publicShow(string $id)
    {
        try {
            $hotel = Hotel::where('hotel_id', $id)
                ->where('hotel_status', 1) // Only active hotels
                ->with(['attachments', 'cities'])
                ->first();
            
            if (!$hotel) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hotel not found or inactive',
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $hotel,
                'hotel' => $hotel
            ], 200);
        } catch (Exception $e) {
            Log::error('Public hotel show error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch hotel details',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */



    public function show(string $id)
    {
        try {
            $hotel = Hotel::with(['attachment', 'users.role', 'cities'])->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $hotel
            ], 200);
        } catch (Exception $e) {
            Log::error('Hotel show error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Hotel not found',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        // Convert empty strings to null for optional numeric fields
        $input = $request->all();
        if (isset($input['star_level']) && $input['star_level'] === '') $input['star_level'] = null;
        if (isset($input['latitude']) && $input['latitude'] === '') $input['latitude'] = null;
        if (isset($input['longitude']) && $input['longitude'] === '') $input['longitude'] = null;

        // Handle JSON strings from multipart/form-data
        if (isset($input['hotel_name']) && is_string($input['hotel_name'])) {
            $decoded = json_decode($input['hotel_name'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $input['hotel_name'] = $decoded;
            }
        }
        if (isset($input['hotel_description']) && is_string($input['hotel_description'])) {
            $decoded = json_decode($input['hotel_description'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $input['hotel_description'] = $decoded;
            }
        }

        $validator = \Illuminate\Support\Facades\Validator::make($input, [
            'hotel_name' => 'required|array',
            'hotel_name.en' => 'required|string|max:255',
            'star_level' => 'nullable|numeric|min:1|max:5',
            'contact_number' => 'required|string|regex:/^\+?[0-9]{10,15}$/',
            'email' => 'nullable|string|email',
            'website_url' => 'nullable|url',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'hotel_addressline1' => 'required|string|max:255',
            'city_id' => 'required|exists:cities,city_id',
            'hotel_description' => 'nullable|array',
            'hotel_description.en' => 'nullable|string|max:1000',
            'hotel_status' => 'required|boolean',
            'logo' => 'nullable|string',
            'logo_file' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        DB::beginTransaction();
        
        try {
            $hotel = Hotel::findOrFail($id);
            $hotel->update($validated);

            // Handle logo update if provided
            if ($request->hasFile('logo_file') || ($request->has('logo') && !empty($validated['logo']))) {
                $logoPath = null;
                $logoFileName = null;
                $logoFileType = null;
                $logoFileSize = null;

                if ($request->hasFile('logo_file')) {
                    // Handle file upload
                    $file = $request->file('logo_file');
                    $logoFileName = 'hotel_logo_' . $hotel->hotel_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                    $logoPath = $file->storeAs('attachments/hotels', $logoFileName, 'public');
                    $logoFileType = $file->getMimeType();
                    $logoFileSize = $file->getSize();
                } elseif ($request->has('logo') && !empty($validated['logo'])) {
                    // Handle base64 upload
                    $base64Image = $validated['logo'];
                    
                    // Extract base64 data
                    if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
                        $base64Image = substr($base64Image, strpos($base64Image, ',') + 1);
                        $type = strtolower($type[1]); // jpg, png, gif, webp
                        
                        // Validate image type
                        if (!in_array($type, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                            throw new Exception('Invalid image type');
                        }
                        
                        $base64Image = base64_decode($base64Image);
                        
                        if ($base64Image === false) {
                            throw new Exception('Base64 decode failed');
                        }
                        
                        // Generate filename
                        $logoFileName = 'hotel_logo_' . $hotel->hotel_id . '_' . time() . '.' . $type;
                        $logoPath = 'attachments/hotels/' . $logoFileName;
                        
                        // Delete old logo if exists
                        $oldAttachment = Attachment::where('hotel_id', $hotel->hotel_id)
                            ->where('attachment_type', 'logo')
                            ->first();
                        
                        if ($oldAttachment && $oldAttachment->file_path) {
                            $oldPath = str_replace('/storage/', '', $oldAttachment->file_path);
                            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($oldPath)) {
                                \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
                            }
                        }
                        
                        // Store the file
                        \Illuminate\Support\Facades\Storage::disk('public')->put($logoPath, $base64Image);
                        
                        $logoFileType = 'image/' . $type;
                        $logoFileSize = strlen($base64Image);
                    }
                }

                // Update or create attachment
                if ($logoPath) {
                    \Log::info('Updating hotel logo attachment', [
                        'hotel_id' => $hotel->hotel_id,
                        'file_name' => $logoFileName,
                        'file_path' => '/storage/' . $logoPath
                    ]);
                    
                    $attachment = Attachment::updateOrCreate(
                        [
                            'hotel_id' => $hotel->hotel_id,
                            'attachment_type' => 'logo',
                        ],
                        [
                            'file_name' => $logoFileName,
                            'file_type' => $logoFileType,
                            'file_size' => $logoFileSize,
                            'file_path' => '/storage/' . $logoPath,
                            'user_id' => null,
                            'item_id' => null,
                        ]
                    );
                    
                    \Log::info('Hotel logo attachment updated', ['attachment_id' => $attachment->attachment_id]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Hotel updated successfully',
                'hotel' => $hotel->load('attachments'),
                'data' => $hotel->load('attachments'),
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Hotel update error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update hotel',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::beginTransaction();
        
        try {
            $hotel = Hotel::findOrFail($id);

            // Delete related data
            $hotel->attachment()->delete();
            $hotel->users()->delete();
            $hotel->category()->delete();
            $hotel->feedback()->delete();
            $hotel->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Hotel and all related data deleted successfully'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Hotel deletion error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete hotel',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get staff for a hotel (Super Admin only)
     */
    public function staff(Request $request, $hotelId)
    {
        try {
            $staff = User::where('hotel_id', $hotelId)
                ->whereIn('role_id', [3, 4, 5, 6]) // Manager, Waiter, Kitchen, Cashier
                ->with('role')
                ->get();

            return response()->json([
                'success' => true,
                'hotel_id' => $hotelId,
                'staff_count' => $staff->count(),
                'staff' => $staff
            ], 200);
        } catch (Exception $e) {
            Log::error('Staff fetch error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch staff',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get customers who have placed orders at the authenticated user's hotel
     */
    public function getCustomers()
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                ], 401);
            }
            
            // Get the user's hotel ID (hotel scope middleware ensures this is valid)
            $hotelId = $user->hotel_id;
            
            if (!$hotelId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hotel associated with your account',
                ], 400);
            }

            $customers = User::where('role_id', 7)
                ->whereHas('orders', function($query) use ($hotelId) {
                    $query->where('hotel_id', $hotelId);
                })
                ->withCount(['orders' => function($query) use ($hotelId) {
                    $query->where('hotel_id', $hotelId);
                }])
                ->with(['orders' => function($query) use ($hotelId) {
                    $query->where('hotel_id', $hotelId)
                          ->select('user_id', 'grand_amount', 'created_at');
                }])
                ->get()
                ->map(function($customer) {
                    return [
                        'user_id' => $customer->user_id,
                        'user_name' => $customer->user_name,
                        'email' => $customer->email,
                        'phone_number' => $customer->phone_number,
                        'profile_picture_url' => $customer->profile_picture_url,
                        'total_orders' => $customer->orders_count,
                        'total_spent' => $customer->orders->sum('grand_amount'),
                        'last_order_date' => $customer->orders->max('created_at'),
                    ];
                });

            return response()->json([
                'success' => true,
                'hotel_id' => $hotelId,
                'customer_count' => $customers->count(),
                'customers' => $customers
            ], 200);
        } catch (Exception $e) {
            Log::error('Customers fetch error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch customers',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get detailed information for a specific customer at the authenticated user's hotel
     */
    public function getCustomerDetail($userId)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                ], 401);
            }
            
            // Get the user's hotel ID (hotel scope middleware ensures this is valid)
            $hotelId = $user->hotel_id;
            
            if (!$hotelId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hotel associated with your account',
                ], 400);
            }

            $customer = User::where('role_id', 7)
                ->where('user_id', $userId)
                ->whereHas('orders', function($query) use ($hotelId) {
                    $query->where('hotel_id', $hotelId);
                })
                ->withCount(['orders' => function($query) use ($hotelId) {
                    $query->where('hotel_id', $hotelId);
                }])
                ->with(['orders' => function($query) use ($hotelId) {
                    $query->where('hotel_id', $hotelId)
                          ->select('user_id', 'grand_amount', 'created_at', 'order_status', 'payment_status');
                }])
                ->first();

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found or has no orders at your hotel',
                ], 404);
            }

            $customerData = [
                'user_id' => $customer->user_id,
                'user_name' => $customer->user_name,
                'email' => $customer->email,
                'phone_number' => $customer->phone_number,
                'profile_picture_url' => $customer->profile_picture_url,
                'hotel_id' => $hotelId,
                'role_id' => $customer->role_id,
                'created_at' => $customer->created_at,
                'email_verified_at' => $customer->email_verified_at,
                'total_orders' => $customer->orders_count,
                'total_spent' => $customer->orders->sum('grand_amount'),
                'avg_order_value' => $customer->orders_count > 0 ? $customer->orders->sum('grand_amount') / $customer->orders_count : 0,
                'last_order_date' => $customer->orders->max('created_at'),
            ];

            return response()->json([
                'success' => true,
                'customer' => $customerData
            ], 200);
        } catch (Exception $e) {
            Log::error('Customer detail fetch error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch customer details',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Admin index - Super Admin view all hotels with detailed information
     */
    public function adminIndex()
    {
        try {
            $hotels = Hotel::withCount(['users', 'category', 'feedback'])
                ->with(['attachments', 'cities', 'users' => function($query) {
                    $query->where('role_id', 2)->with('role'); // Hotel Admins
                }])
                ->get()
                ->map(function($hotel) {
                    return [
                        'hotel_id' => $hotel->hotel_id,
                        'hotel_name' => $hotel->hotel_name,
                        'star_level' => $hotel->star_level,
                        'contact_number' => $hotel->contact_number,
                        'email' => $hotel->email,
                        'city' => $hotel->cities->city_name ?? null,
                        'hotel_status' => $hotel->hotel_status,
                        'total_staff' => $hotel->users_count,
                        'total_categories' => $hotel->category_count,
                        'total_feedback' => $hotel->feedback_count,
                        'hotel_admin' => $hotel->users->first(),
                        'created_at' => $hotel->created_at,
                        'updated_at' => $hotel->updated_at,
                    ];
                });
            
            return response()->json([
                'success' => true,
                'total_hotels' => $hotels->count(),
                'hotels' => $hotels,
            ], 200);
        } catch (Exception $e) {
            Log::error('Admin hotels fetch error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch hotels',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * System health monitoring (Super Admin only)
     */
    public function systemHealth()
    {
        try {
            $health = [
                'database' => $this->checkDatabaseHealth(),
                'hotels' => $this->getHotelStats(),
                'users' => $this->getUserStats(),
                'orders' => $this->getOrderStats(),
                'system_uptime' => $this->getSystemUptime(),
                'api_performance' => $this->getApiPerformance(),
            ];

            return response()->json([
                'success' => true,
                'system_health' => $health,
                'timestamp' => now(),
            ], 200);
        } catch (Exception $e) {
            Log::error('System health check error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to check system health',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * System statistics (Super Admin only)
     */
    public function systemStats()
    {
        try {
            $stats = [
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

            return response()->json([
                'success' => true,
                'system_stats' => $stats,
                'timestamp' => now(),
            ], 200);
        } catch (Exception $e) {
            Log::error('System stats error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch system statistics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Hotel reports for Hotel Admin and Manager
     */
    public function getHotelReports()
    {
        try {
            $user = Auth::user();
            $hotelId = $user->hotel_id;

            if (!$hotelId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hotel associated with your account',
                ], 400);
            }

            $reports = [
                'hotel_info' => Hotel::find($hotelId),
                'staff_count' => User::where('hotel_id', $hotelId)->count(),
                'staff_by_role' => User::where('hotel_id', $hotelId)
                    ->join('roles', 'users.role_id', '=', 'roles.role_id')
                    ->select('roles.role_name', DB::raw('count(*) as count'))
                    ->groupBy('roles.role_name')
                    ->get(),
                'menu_categories' => DB::table('menu_categories')
                    ->where('hotel_id', $hotelId)
                    ->count(),
                'total_orders' => DB::table('orders')
                    ->where('hotel_id', $hotelId)
                    ->count(),
                'total_revenue' => DB::table('orders')
                    ->where('hotel_id', $hotelId)
                    ->where('payment_status', 'completed')
                    ->sum('grand_amount'),
                'feedback_count' => DB::table('feedback')
                    ->where('hotel_id', $hotelId)
                    ->count(),
                'average_rating' => DB::table('feedback')
                    ->where('hotel_id', $hotelId)
                    ->avg('rating'),
            ];

            return response()->json([
                'success' => true,
                'hotel_reports' => $reports,
                'timestamp' => now(),
            ], 200);
        } catch (Exception $e) {
            Log::error('Hotel reports error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch hotel reports',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // Private helper methods for system health
    private function checkDatabaseHealth()
    {
        try {
            DB::connection()->getPdo();
            return ['status' => 'healthy', 'message' => 'Database connection successful'];
        } catch (Exception $e) {
            return ['status' => 'unhealthy', 'message' => 'Database connection failed: ' . $e->getMessage()];
        }
    }

    private function getHotelStats()
    {
        return [
            'total' => Hotel::count(),
            'active' => Hotel::where('hotel_status', true)->count(),
            'inactive' => Hotel::where('hotel_status', false)->count(),
        ];
    }

    private function getUserStats()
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

    private function getOrderStats()
    {
        return [
            'total' => DB::table('orders')->count(),
            'today' => DB::table('orders')->whereDate('created_at', today())->count(),
            'this_month' => DB::table('orders')->whereMonth('created_at', now()->month)->count(),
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


//-----notification




// 1. New Helper Method (Accessible by all other methods)
private function base64UrlEncode($data)
{
    return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
}

// 2. Updated Access Token Method
private function getFcmAccessToken($jsonPath)
{
    $json = json_decode(file_get_contents($jsonPath), true);
    $now = time();

    // Use $this->base64UrlEncode instead of a variable
    $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $payload = $this->base64UrlEncode(json_encode([
        'iss' => $json['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now - 60, 
        'exp' => $now + 3540 
    ]));

    $privateKey = $json['private_key'];
    $signature = '';
    
    if (!openssl_sign("$header.$payload", $signature, $privateKey, 'SHA256')) {
        \Log::error("FCM: OpenSSL signing failed.");
        return null;
    }

    $jwt = "$header.$payload." . $this->base64UrlEncode($signature);

    $response = \Illuminate\Support\Facades\Http::asForm()
        ->withoutVerifying() 
        ->timeout(60)        
        ->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

    if ($response->failed()) {
        \Log::error("FCM: OAuth Token Request Failed", ['body' => $response->json()]);
        return null;
    }

    return $response->json('access_token');
}

// 3. Updated Notification Method
private function sendNewHotelNotification($hotel)
{
    try {
        $projectId = 'menu-management-app-b220b'; 
        // $jsonPath = storage_path('app/firebase-auth.json');
        $jsonPath = file_exists(base_path('firebase-auth.json')) 
            ? base_path('firebase-auth.json') 
            : storage_path('app/firebase-auth.json');

        if (!file_exists($jsonPath)) return;

        $accessToken = $this->getFcmAccessToken($jsonPath);
        if (!$accessToken) return;

        $hotelNameEn = is_array($hotel->hotel_name) 
            ? ($hotel->hotel_name['en'] ?? 'A new hotel') 
            : $hotel->hotel_name;

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $response = \Illuminate\Support\Facades\Http::withToken($accessToken)
            // ->withoutVerifying()
            ->timeout(60)
            ->post($url, [
                "message" => [
                    "topic" => "hotels",
                    "notification" => [
                        "title" => "New Hotel Joined!",
                        "body" => "Welcome {$hotelNameEn} to our platform!"
                    ],
                    "android" => [
                        "notification" => [
                            "click_action" => "FLUTTER_NOTIFICATION_CLICK",
                            "sound" => "default"
                        ]
                    ]
                ]
            ]);

        \Log::info("FCM Notification Final Result", [
            'status' => $response->status(), 
            'body' => $response->json()
        ]);

    } catch (\Exception $e) {
        \Log::error("FCM Notification Exception: " . $e->getMessage());
    }
}
}
