<?php

use Illuminate\Support\Facades\Route;
use NawrasBukhari\Epay\Controllers\CallbackController;
use NawrasBukhari\Epay\Controllers\InvoiceController;
use NawrasBukhari\Epay\Controllers\WidgetController;

// The bank has no session and no CSRF token, so this route stays outside the "web" group.
Route::post('/epay/callback', [CallbackController::class, 'callback'])
    ->middleware('throttle:' . max(1, (int) config('epay.rate_limit_callback')) . ',1')
    ->name('epay.callback');

Route::middleware('web')->group(function () {
    Route::get('/epay/success', [CallbackController::class, 'success'])->name('epay.success');
    Route::get('/epay/failure', [CallbackController::class, 'failure'])->name('epay.failure');

    // Used by the pay button, so guests can reach it.
    Route::post('/epay/api/widget/config', [WidgetController::class, 'getWidgetConfig'])
        ->name('epay.api.widget.config');
});

// These create invoices and return customers' names, phones and emails. They exist only
// once the application says who may use them.
if (config('epay.api_middleware')) {
    Route::middleware(config('epay.api_middleware'))->prefix('epay/api')->name('epay.api.')->group(function () {
        Route::post('/invoice', [InvoiceController::class, 'create'])->name('invoice.create');
        Route::get('/invoice/status', [InvoiceController::class, 'status'])->name('invoice.status');
        Route::get('/transaction/status', [InvoiceController::class, 'transactionStatus'])->name('transaction.status');
    });
}
