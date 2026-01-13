<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/payment-success/{tx_ref}', function($tx_ref) {
    // You can also verify the status here if you want to be safe
    return view('payment_result', ['status' => 'success', 'orderId' => 'Check App']);
})->name('payment.success');
