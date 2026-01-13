<?php



namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class ChapaController extends Controller
{
  
    public function initialize(Request $request)
    {
        
 


    $orderIds = explode(',', $request->order_ids);
    
    // 2. Generate Reference (use first ID for identification)
    $tx_ref = 'ORDER_' . $orderIds[0] . '_' . time();

    // 3. UPDATE EVERY ORDER in the cart with this same reference
    Order::whereIn('order_id', $orderIds)->update([
        'chapa_tx_ref' => $tx_ref
    ]);

        // 3. Prepare data for Chapa
        $data = [
            'amount' => (float) $request->amount,
            'currency' => 'ETB',
            'email' => $request->email ?? 'customer@example.com',
            'first_name' => $request->first_name ?? 'Customer',
            'last_name' => $request->last_name ?? 'User',
            'tx_ref' => $tx_ref,
            'callback_url' => route('chapa.callback', [$tx_ref]),
           // 'return_url' => "https://flatulently-unmourning-ami.ngrok-free.dev/payment-success/" . $tx_ref,
           'return_url' => env('APP_URL') . "/payment-success/" . $tx_ref,
            // 'return_url' => "https://tossa.qimemtech.com/payment-success/" . $tx_ref,
            'customization' => [
                'title' => 'Order Payment',
                'description' => 'Payment for Order ID ' . $request->order_id 
            ]
        ];

        try {
            $response = Http::withToken(env('CHAPA_SECRET_KEY'))
                ->post('https://api.chapa.co/v1/transaction/initialize', $data);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'checkout_url' => $response->json()['data']['checkout_url']
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Chapa API Error: ' . ($response->json()['message'] ?? 'Unknown'),
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server Error: ' . $e->getMessage()
            ], 500);
        }
    }



public function callback(Request $request, $tx_ref)
{
    Log::info("Webhook reached the controller for Ref: " . $tx_ref);
    $chapaSignature = $request->header('x-chapa-signature');
    $localHash = env('CHAPA_WEBHOOK_HASH');

    if (app()->environment('production') || $chapaSignature) {
        if ($chapaSignature !== $localHash) {
            Log::warning("Unauthorized Webhook Attempt! Ref: " . $tx_ref);
            return response()->json(['message' => 'Unauthorized'], 401);
        }
    }

    $response = Http::withToken(env('CHAPA_SECRET_KEY'))
        ->get('https://api.chapa.co/v1/transaction/verify/' . $tx_ref);
    $data = $response->json();

    if ($response->successful() && isset($data['data']) && $data['data']['status'] === 'success') {
        
   

        $chapaInternalRef = $data['data']['reference'] ?? 'NOT_FOUND';

        // 3. Construct the official receipt URL
        $officialReceiptUrl = "https://chapa.link/payment-receipt/" . $chapaInternalRef;


        $updated = Order::where('chapa_tx_ref', $tx_ref)->update([
            'payment_status' => 'completed',
            // 'order_status' => 'completed',
            'receipt_url' => $officialReceiptUrl 
        ]);

        return view('payment_result', ['status' => 'success', 'orderId' => $tx_ref, 'receipt_url' => $officialReceiptUrl]);


    }

    // Handle Failure (Checkbox 2 logic)
    Log::error("Payment failed or verification failed for: " . $tx_ref);
    
    // return "Payment Failed";
      return view('payment_result', ['status' => 'failed']);
}



}




