<?php

namespace App\Http\Controllers;

use App\Models\Cities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;

class CitiesController extends Controller
{
    /**
     * Display a listing of cities for dropdown selection
     */
    public function index()
    {
        try {
            $cities = Cities::select(['city_id', 'city_name', 'region', 'country'])
                ->orderBy('city_name')
                ->get()
                ->map(function ($city) {
                    // Extract English name from JSON field, fallback to first available language
                    $cityName = is_array($city->city_name) 
                        ? ($city->city_name['en'] ?? array_values($city->city_name)[0] ?? 'Unknown City')
                        : $city->city_name;
                    
                    $region = is_array($city->region) 
                        ? ($city->region['en'] ?? array_values($city->region)[0] ?? '')
                        : $city->region;
                    
                    $country = is_array($city->country) 
                        ? ($city->country['en'] ?? array_values($city->country)[0] ?? '')
                        : $city->country;
                    
                    return [
                        'city_id' => $city->city_id,
                        'city_name' => $cityName,
                        'region' => $region,
                        'country' => $country,
                        'display_name' => $cityName . ($region ? ", {$region}" : '') . ($country ? ", {$country}" : '')
                    ];
                });
            
            return response()->json([
                'success' => true,
                'cities' => $cities,
                'data' => $cities,
            ], 200);
        } catch (Exception $e) {
            Log::error('Cities fetch error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch cities',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified city
     */
    public function show(string $id)
    {
        try {
            $city = Cities::findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $city
            ], 200);
        } catch (Exception $e) {
            Log::error('City show error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'City not found',
                'error' => $e->getMessage(),
            ], 404);
        }
    }
}