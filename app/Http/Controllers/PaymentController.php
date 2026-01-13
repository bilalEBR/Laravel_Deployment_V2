<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function initChapa(Request $request)
    {
        Log::info('Chapa payment initialization request:', $request->all());
        
        // Validate request
        $validated = $request->validate([
            'order_ids' => 'nullable',
            'email' => 'required|email',
            'first_name' => 'required|string',
            'last_name' => 'nullable|string',
            'phone_number' => 'nullable|string',
            'amount' => 'required|numeric',
            'hotel_id' => 'nullable',
            'tx_ref' => 'nullable|string',
            'callback_url' => 'nullable|url',
            'return_url' => 'nullable|url'
        ]);

        // FIX: Handle order_ids properly
        $orderIds = !empty($validated['order_ids']) 
            ? (is_array($validated['order_ids']) ? $validated['order_ids'] : explode(',', $validated['order_ids']))
            : ['TEST_ORDER'];

        Log::info('Processed order IDs:', $orderIds);

        // Generate tx_ref if not provided
        $txRef = $validated['tx_ref'] ?? 'TEST_' . time();

        $email = trim(strtolower($validated['email']));

        // Prepare Chapa API request
        $chapaData = [
            'amount' => $validated['amount'],
            'currency' => 'ETB',
            'email' => $email,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? 'Customer',
            'phone_number' => $validated['phone_number'] ?? '',
            'tx_ref' => $txRef,
            'callback_url' => $validated['callback_url'] ?? config('app.url') . '/api/pay/chapa/callback',
            'return_url' => $validated['return_url'] ?? config('app.url') . '/api/pay/chapa/return',
            'customization' => [
                'title' => 'Order Payment',
                'description' => 'Payment for orders ' . implode(' ', $orderIds)
            ]
        ];

        Log::info('Sending to Chapa API:', [
            'url' => config('services.chapa.api_url') . '/transaction/initialize',
            'data' => $chapaData,
            'email_debug' => [
                'raw' => $email,
                'json' => json_encode($email),
                'length' => strlen($email)
            ],
            'headers' => [
                'Authorization' => 'Bearer ' . substr(config('services.chapa.secret_key'), 0, 10) . '...',
            ]
        ]);

        // Call Chapa API
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.chapa.secret_key'),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->withOptions([
            'verify' => false,
        ])->post(config('services.chapa.api_url') . '/transaction/initialize', $chapaData);

        Log::info('Chapa API response body:', $response->json() ?? ['raw' => $response->body()]);

        if ($response->successful()) {
            $responseData = $response->json();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Payment initialized successfully',
                'data' => [
                    'checkout_url' => $responseData['data']['checkout_url']
                ]
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Payment initialization failed',
            'error' => $response->json()
        ], 400);
    }

    public function verifyChapa($txRef)
    {
        try {
            Log::info('Verifying Chapa payment:', ['tx_ref' => $txRef]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.chapa.secret_key'),
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->withOptions([
                'verify' => false, // Disable SSL verification for development
            ])->get(config('services.chapa.api_url') . '/transaction/verify/' . $txRef);

            Log::info('Chapa verification response:', $response->json());

            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Payment verification successful',
                    'data' => $response->json()['data']
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Payment verification failed'
            ], 400);

        } catch (\Exception $e) {
            Log::error('Chapa payment verification error: ' . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Verification error: ' . $e->getMessage()
            ], 500);
        }
    }
}
