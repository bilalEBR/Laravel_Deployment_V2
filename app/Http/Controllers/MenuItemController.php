<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\MenuItem;
use App\Models\Attachment;
use App\Models\MenuCategory;
use Exception;
use App\Http\Requests\StoreMenuItemRequest;
use App\Http\Requests\UpdateMenuItemRequest;
use App\Services\PermissionService;

class MenuItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $query = MenuItem::with(['attachment', 'category']);
            
            // Apply hotel scoping for authenticated users (not Super Admin or Customer)
            if ($user && !PermissionService::isSuperAdmin($user) && !PermissionService::isCustomer($user)) {
                if ($user->hotel_id) {
                    // For hotel staff, only show items from their hotel
                    $query->whereHas('category', function ($q) use ($user) {
                        $q->where('hotel_id', $user->hotel_id);
                    });
                } else {
                    // User has no hotel_id, return no results
                    $query->whereRaw('1 = 0');
                }
            }
            
            // Check if category_id is provided
            if ($request->has('category_id')) {
                $request->validate([
                    'category_id' => 'required|exists:menu_categories,category_id',
                ]);

                $query->where('category_id', $request->category_id);
            }
            
            $menu_items = $query->get();

            if ($menu_items->isEmpty()) {
                return response()->json([
                    'message' => 'No menu items found.',
                    'menu_items' => [],
                    'items' => [], // For frontend compatibility
                ], 200);
            }

            return response()->json([
                'message' => 'Menu items retrieved successfully.',
                'menu_item_count' => $menu_items->count(),
                'menu_items' => $menu_items,
                'items' => $menu_items, // For frontend compatibility
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve menu items.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMenuItemRequest $request)
    {
        DB::beginTransaction();
        try {
            $validated = $request->validated();

            // Separate menu item data
            $menu_item_data = $validated;

            // Handle photo upload if provided (base64)
            $photo_url = null;
            if (isset($validated['photo']) && !empty($validated['photo'])) {
                $photoData = $this->handleBase64PhotoUpload($validated['photo'], null);
                $photo_url = $photoData['url'];
            }

            // Remove photo from menu item data as it's handled separately
            if (isset($menu_item_data['photo'])) {
                unset($menu_item_data['photo']);
            }

            // Handle attachment if provided (legacy support)
            if (isset($validated['attachment'])) {
                unset($menu_item_data['attachment']);
            }

            // Add photo_url to menu item data
            if ($photo_url) {
                $menu_item_data['photo_url'] = $photo_url;
            }

            // Create menu item
            $menu_item = MenuItem::create($menu_item_data);

            // Create attachment record if photo was uploaded
            if ($photo_url) {
                Attachment::create([
                    'item_id' => $menu_item->item_id,
                    'file_name' => $photoData['filename'],
                    'file_type' => $photoData['file_type'],
                    'file_size' => $photoData['file_size'],
                    'file_path' => $photo_url,
                    'attachment_type' => 'item_image',
                ]);
            }

            // Create attachment if provided (legacy support)
            if (isset($validated['attachment']) && is_array($validated['attachment'])) {
                foreach ($validated['attachment'] as $attachment) {
                    // Note: Fixed typo from Attachement to Attachment
                    Attachment::create([
                        'item_id' => $menu_item->item_id,
                        'file_name' => $attachment['file_name'] ?? null,
                        'file_type' => $attachment['file_type'] ?? null,
                        'file_size' => $attachment['file_size'] ?? null,
                        'file_path' => $attachment['file_path'] ?? null,
                        'attachment_type' => $attachment['attachment_type'] ?? 'item_image',
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Menu item created successfully.',
                'data' => $menu_item->load('attachment'),
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Menu item creation failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Menu item creation failed.',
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
            $menu_item = MenuItem::with('attachment', 'category','feedback')
                ->findOrFail($id);

            return response()->json([
                'message' => 'Menu item retrieved successfully.',
                'data' => $menu_item,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Menu item not found.',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMenuItemRequest $request, string $id)
    {
        DB::beginTransaction();
        try {
            $menu_item = MenuItem::findOrFail($id);
            $menu_item_data = $request->validated();

            // Handle photo upload if provided (base64)
            $photo_url = null;
            if (isset($menu_item_data['photo']) && !empty($menu_item_data['photo'])) {
                // Delete old photo if exists
                if ($menu_item->photo_url) {
                    $oldPath = str_replace('/storage/', '', $menu_item->photo_url);
                    if (Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }
                
                $photoData = $this->handleBase64PhotoUpload($menu_item_data['photo'], $id);
                $photo_url = $photoData['url'];
                $menu_item_data['photo_url'] = $photo_url;
            }

            // Remove photo from menu item data as it's handled separately
            if (isset($menu_item_data['photo'])) {
                unset($menu_item_data['photo']);
            }

            // Handle attachment if provided
            if (isset($menu_item_data['attachment'])) {
                unset($menu_item_data['attachment']);
            }

            $menu_item->update($menu_item_data);

            // Update attachment record if photo was uploaded
            if ($photo_url) {
                // Delete existing attachment for item_image type
                $menu_item->attachment()->where('attachment_type', 'item_image')->delete();
                
                // Create new attachment
                Attachment::create([
                    'item_id' => $menu_item->item_id,
                    'file_name' => $photoData['filename'],
                    'file_type' => $photoData['file_type'],
                    'file_size' => $photoData['file_size'],
                    'file_path' => $photo_url,
                    'attachment_type' => 'item_image',
                ]);
            }

            // Update attachment if provided (legacy support)
            if ($request->has('attachment') && is_array($request->attachment)) {
                // Delete existing attachment
                $menu_item->attachment()->delete();

                // Create new attachment
                foreach ($request->attachment as $attachment) {
                    Attachment::create([
                        'item_id' => $menu_item->item_id,
                        'file_name' => $attachment['file_name'] ?? null,
                        'file_type' => $attachment['file_type'] ?? null,
                        'file_size' => $attachment['file_size'] ?? null,
                        'file_path' => $attachment['file_path'] ?? null,
                        'attachment_type' => $attachment['attachment_type'] ?? 'item_image',
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Menu item updated successfully.',
                'data' => $menu_item->load('attachment'),
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Menu item update failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Menu item update failed.',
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
            $menu_item = MenuItem::findOrFail($id);

            // Delete photo file if exists
            if ($menu_item->photo_url) {
                $oldPath = str_replace('/storage/', '', $menu_item->photo_url);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            // Delete associated attachment
            $menu_item->attachment()->delete();

            // Delete the menu item
            $menu_item->delete();

            DB::commit();
            return response()->json([
                'message' => 'Menu item deleted successfully.',
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Menu item deletion failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle base64 photo upload for menu items
     * 
     * @param string $base64Photo
     * @param int|null $itemId
     * @return string|null
     */
    private function handleBase64PhotoUpload($base64Photo, $itemId = null)
    {
        try {
            // Check if it's a valid base64 image
            if (!preg_match('/^data:image\/(\w+);base64,/', $base64Photo, $matches)) {
                throw new Exception('Invalid base64 image format');
            }

            $imageType = $matches[1]; // jpg, png, etc.
            
            // Remove the data:image/xxx;base64, part
            $base64Data = substr($base64Photo, strpos($base64Photo, ',') + 1);
            
            // Decode base64
            $imageData = base64_decode($base64Data);
            
            if ($imageData === false) {
                throw new Exception('Failed to decode base64 image');
            }

            // Calculate file size from decoded data
            $fileSize = strlen($imageData);

            // Generate unique filename
            $filename = 'menu_item_' . ($itemId ?? 'new') . '_' . time() . '.' . $imageType;
            
            // Define storage path - using attachments/menu-items structure
            $path = 'attachments/menu-items';
            
            // Create full file path
            $filePath = $path . '/' . $filename;
            
            // Store the file
            $stored = Storage::disk('public')->put($filePath, $imageData);
            
            if (!$stored) {
                throw new Exception('Failed to store image file');
            }
            
            // Generate URL
            $url = '/storage/' . $filePath;
            
            Log::info('Menu item photo uploaded successfully', [
                'item_id' => $itemId,
                'file_path' => $filePath,
                'url' => $url,
                'file_size' => $fileSize
            ]);
            
            return [
                'url' => $url,
                'filename' => $filename,
                'file_size' => $fileSize,
                'file_type' => $imageType
            ];
            
        } catch (Exception $e) {
            Log::error('Menu item photo upload error: ' . $e->getMessage());
            throw $e;
        }
    }
}
