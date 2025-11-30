<?php

use Illuminate\Support\Facades\Route;
use NawrasBukhari\Epay\Controllers\CallbackController;
use NawrasBukhari\Epay\Controllers\InvoiceController;
use NawrasBukhari\Epay\Controllers\WidgetController;

/*
|--------------------------------------------------------------------------
| ePay Routes
|--------------------------------------------------------------------------
|
| Routes for ePayment.kz integration.
|
*/

// Callback routes (CSRF disabled for webhooks)
Route::middleware(['web'])->group(function () {
    Route::post('/epay/callback', [CallbackController::class, 'callback'])
        ->name('epay.callback')
        ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
    
    Route::get('/epay/success', [CallbackController::class, 'success'])
        ->name('epay.success');
    
    Route::get('/epay/failure', [CallbackController::class, 'failure'])
        ->name('epay.failure');
});

// API routes
Route::middleware(['web'])->prefix('epay/api')->name('epay.api.')->group(function () {
    // Invoice routes
    Route::post('/invoice', [InvoiceController::class, 'create'])
        ->name('invoice.create');
    
    Route::get('/invoice/status', [InvoiceController::class, 'status'])
        ->name('invoice.status');
    
    Route::get('/transaction/status', [InvoiceController::class, 'transactionStatus'])
        ->name('transaction.status');
    
    // Widget routes
    Route::post('/widget/config', [WidgetController::class, 'getWidgetConfig'])
        ->name('widget.config');
});

