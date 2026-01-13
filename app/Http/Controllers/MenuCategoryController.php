<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory; // Fixed model name
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\PermissionService;
use Exception;

class MenuCategoryController extends Controller
{
    /**
     * Display a listing of the resource (hotel scoped)
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            
            $query = MenuCategory::with('menuitems');
            
            // Apply hotel scoping
            if ($user) {
                if (PermissionService::isSuperAdmin($user)) {
                    // Super Admin can see all categories, optionally filter by hotel
                    if ($request->has('hotel_id')) {
                        $query->where('hotel_id', $request->hotel_id);
                    }
                } elseif (PermissionService::isCustomer($user)) {
                    // Customers can see categories from all hotels (for browsing)
                    if ($request->has('hotel_id')) {
                        $query->where('hotel_id', $request->hotel_id);
                    }
                } else {
                    // Staff members see only their hotel's categories
                    if (!$user->hotel_id) {
                        return response()->json([
                            'success' => false,
                            'message' => 'No hotel associated with your account',
                        ], 400);
                    }
                    $query->where('hotel_id', $user->hotel_id);
                }
            } else {
                // Unauthenticated users need hotel_id parameter
                $request->validate(['hotel_id' => 'required|exists:hotels,hotel_id']);
                $query->where('hotel_id', $request->hotel_id);
            }

            $categories = $query->get();

            return response()->json([
                'success' => true,
                'category_count' => $categories->count(),
                'data' => $categories, // Add 'data' key for frontend compatibility
                'menu_categories' => $categories,
                'hotel_id' => $user ? $user->hotel_id : $request->hotel_id,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch menu categories',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage (hotel scoped)
     */
    public function store(Request $request)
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
                'category_name' => [
                    'required',
                    'array',
                ],
                'category_name.en' => [
                    'required',
                    'string',
                    'max:255',
                ],
                'category_description' => 'nullable|array',
                'category_description.en' => 'nullable|string|max:500',
                'is_category_active' => 'boolean|sometimes'
            ]);

            // Check for duplicate category name in the same hotel
            $existingCategory = MenuCategory::where('hotel_id', $user->hotel_id)
                ->where('category_name->en', $validated['category_name']['en'])
                ->first();

            if ($existingCategory) {
                return response()->json([
                    'success' => false,
                    'message' => 'A category with this name already exists in your hotel',
                ], 422);
            }

            // Attach hotel_id from logged-in user
            $validated['hotel_id'] = $user->hotel_id;
            $validated['is_category_active'] = $validated['is_category_active'] ?? true;

            $category = MenuCategory::create($validated);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Menu Category created successfully',
                'data' => $category->load('menuitems')
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Category creation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource (hotel scoped)
     */
    public function show(string $id)
    {
        try {
            $user = Auth::user();
            
            $query = MenuCategory::where('category_id', $id)->with('menuitems');
            
            // Apply hotel scoping
            if ($user && !PermissionService::isSuperAdmin($user) && !PermissionService::isCustomer($user)) {
                if (!$user->hotel_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No hotel associated with your account',
                    ], 400);
                }
                $query->where('hotel_id', $user->hotel_id);
            }

            $category = $query->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => $category
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Category not found',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage (hotel scoped)
     */
    public function update(Request $request, string $id)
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

            $category = MenuCategory::where('category_id', $id)
                ->where('hotel_id', $user->hotel_id)
                ->firstOrFail();

            $validated = $request->validate([
                'category_name' => 'nullable|array',
                'category_name.en' => 'nullable|string|max:255',
                'category_description' => 'nullable|array',
                'category_description.en' => 'nullable|string|max:500',
                'is_category_active' => 'nullable|boolean'
            ]);

            // Check for duplicate category name if name is being updated
            if (isset($validated['category_name']['en'])) {
                $existingCategory = MenuCategory::where('hotel_id', $user->hotel_id)
                    ->where('category_name->en', $validated['category_name']['en'])
                    ->where('category_id', '!=', $id)
                    ->first();

                if ($existingCategory) {
                    return response()->json([
                        'success' => false,
                        'message' => 'A category with this name already exists in your hotel',
                    ], 422);
                }
            }

            $category->update(array_filter($validated, function($value) {
                return $value !== null;
            }));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Menu Category updated successfully',
                'data' => $category->load('menuitems')
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Menu Category update failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage (hotel scoped)
     */
    public function destroy(string $id)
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

            $category = MenuCategory::where('category_id', $id)
                ->where('hotel_id', $user->hotel_id)
                ->firstOrFail();

            // Check if category has menu items
            $itemCount = $category->menuitems()->count();
            
            if ($itemCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot delete category. It contains {$itemCount} menu items. Please delete or move the items first.",
                ], 422);
            }

            $category->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Menu Category deleted successfully'
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Menu Category deletion failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Guest view of menu (public, no login required)
     * Only shows verified feedback on menu items
     */
    public function guestView(Request $request)
    {
        try {
            $validated = $request->validate([
                'hotel_id' => 'required|exists:hotels,hotel_id',
            ]);

            $categories = MenuCategory::where('hotel_id', $validated['hotel_id'])
                ->where('is_category_active', 1) // active categories
                ->with(['menuitems' => function ($query) {
                    $query->where('item_status', 1) // active items
                        ->with(['feedback' => function($q) {
                            $q->where('is_verified', true) // only verified feedback
                              ->orderBy('created_at', 'desc');
                        }]);
                }])
                ->get();

            return response()->json([
                'success' => true,
                'hotel_id' => $validated['hotel_id'],
                'menu' => $categories,
                'category_count' => $categories->count(),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch menu',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}