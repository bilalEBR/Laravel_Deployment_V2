<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Payment Status | Tossa</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-color: #D1651C;
            --success-color: #10B981;
            --receipt-blue: #2563EB;
            --error-color: #EF4444;
            --bg-color: #F3F4F6;
        }

        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            margin: 0; display: flex; align-items: center; justify-content: center;
            min-height: 100vh; color: #1F2937; padding: 20px;
        }

        .card {
            width: 100%; max-width: 400px; background: white; border-radius: 30px;
            padding: 40px 24px; text-align: center; box-shadow: 0 20px 40px rgba(0,0,0,0.06);
            position: relative; animation: slideUp 0.5s ease-out;
        }

        .ribbon {
            position: absolute; top: 0; left: 0; right: 0; height: 8px; border-radius: 30px 30px 0 0;
        }
        .bg-success { background: linear-gradient(90deg, #10B981, #059669); }
        .bg-error { background: linear-gradient(90deg, #EF4444, #B91C1C); }

        .icon-box {
            width: 80px; height: 80px; border-radius: 50%; display: flex;
            align-items: center; justify-content: center; margin: 0 auto 24px;
        }
        .icon-success { background: #ECFDF5; color: var(--success-color); }
        .icon-error { background: #FEF2F2; color: var(--error-color); }

        h1 { font-size: 26px; font-weight: 800; margin: 0 0 12px; letter-spacing: -1px; }
        p { color: #6B7280; font-size: 15px; line-height: 1.6; margin: 0 0 24px; }

        .ref-box {
            display: inline-block; background: #F9FAFB; border: 1px solid #E5E7EB;
            padding: 8px 16px; border-radius: 12px; font-size: 13px; font-family: monospace;
            color: #374151; margin-bottom: 30px;
        }

        .actions { display: flex; flex-direction: column; gap: 12px; }

        .btn {
            display: flex; align-items: center; justify-content: center;
            height: 60px; border-radius: 18px; font-weight: 700; font-size: 16px;
            text-decoration: none; transition: all 0.2s ease; width: 100%;
        }

        .btn:active { transform: scale(0.96); }

        /* Return to App Button */
        .btn-app {
            background-color: var(--brand-color); color: white;
            box-shadow: 0 8px 20px rgba(209, 101, 28, 0.25);
        }

        /* View Receipt Button - Blue Theme */
        .btn-receipt {
            background-color: #EFF6FF; color: var(--receipt-blue);
            border: 2px solid #DBEAFE;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

    <div class="card">
        <div class="ribbon {{ $status == 'success' ? 'bg-success' : 'bg-error' }}"></div>

        @if($status == 'success')
            <div class="icon-box icon-success">
                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            
            
            <h1>Payment Success</h1>
            <p>Your order is now being processed. Thank you for your purchase!</p>
            
            <div class="ref-box">Reference: {{ $orderId }}</div>

            <div class="actions">
                
                <!-- CHECKING FOR RECEIPT URL -->
                @if(isset($receipt_url) && $receipt_url)
                    <a href="{{ $receipt_url }}" target="_blank" class="btn btn-receipt">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin-right: 8px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        View Official Receipt
                    </a>
                @endif

                <a href="tossa-app://payment-finished" class="btn btn-app">
                    Return to Tossa App
                </a>
            </div>
        @else
            <div class="icon-box icon-error">
                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </div>
            <h1>Payment Failed</h1>
            <p>We couldn't verify your payment. Please try again or contact support.</p>
            <div class="actions">
                <a href="tossa-app://payment-finished" class="btn btn-app">
                    Go Back & Try Again
                </a>
            </div>
        @endif
    </div>

</body>
</html>