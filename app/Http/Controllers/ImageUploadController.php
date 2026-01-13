<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class ImageUploadController extends Controller
{
    /**
     * Upload hotel logo
     * 
     * @param Request $request
     * @param int $hotelId
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadHotelLogo(Request $request, $hotelId)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'logo' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:5120', // 5MB max
            ]);

            // Find the hotel
            $hotel = Hotel::findOrFail($hotelId);

            // Get the uploaded file
            $file = $request->file('logo');
            
            // Generate unique filename
            $filename = 'logo_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            
            // Define storage path
            $path = "hotels/{$hotelId}/logo";
            
            // Delete old logo if exists
            if ($hotel->logo_url) {
                $oldPath = str_replace('/storage/', '', $hotel->logo_url);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            
            // Store the file
            $filePath = $file->storeAs($path, $filename, 'public');
            
            // Generate URL
            $url = '/storage/' . $filePath;
            
            // Update hotel record
            $hotel->logo_url = $url;
            $hotel->save();

            Log::info('Hotel logo uploaded successfully', [
                'hotel_id' => $hotelId,
                'file_path' => $filePath,
                'url' => $url
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Hotel logo uploaded successfully',
                'logo_url' => $url,
                'file_path' => $filePath,
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Hotel not found',
            ], 404);
        } catch (Exception $e) {
            Log::error('Hotel logo upload error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload hotel logo',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload food photo for menu item
     * 
     * @param Request $request
     * @param int $itemId
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadFoodPhoto(Request $request, $itemId)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'photo' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:5120', // 5MB max
            ]);

            // Find the menu item
            $menuItem = MenuItem::findOrFail($itemId);

            // Get the uploaded file
            $file = $request->file('photo');
            
            // Generate unique filename
            $filename = 'food_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            
            // Define storage path
            $path = "menu-items/{$itemId}";
            
            // Delete old photo if exists
            if ($menuItem->photo_url) {
                $oldPath = str_replace('/storage/', '', $menuItem->photo_url);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            
            // Store the file
            $filePath = $file->storeAs($path, $filename, 'public');
            
            // Generate URL
            $url = '/storage/' . $filePath;
            
            // Update menu item record
            $menuItem->photo_url = $url;
            $menuItem->save();

            Log::info('Food photo uploaded successfully', [
                'item_id' => $itemId,
                'file_path' => $filePath,
                'url' => $url
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Food photo uploaded successfully',
                'photo_url' => $url,
                'file_path' => $filePath,
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Menu item not found',
            ], 404);
        } catch (Exception $e) {
            Log::error('Food photo upload error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload food photo',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
