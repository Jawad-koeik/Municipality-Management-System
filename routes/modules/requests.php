<?php

use App\Http\Controllers\ServiceRequestController;
use Illuminate\Support\Facades\Route;

// Service requests (slot B). Login is already required by routes/web.php.
Route::middleware('role:citizen')->group(function () {
    Route::get('/requests/create', [ServiceRequestController::class, 'create'])->name('requests.create');
});

Route::middleware('role:citizen,clerk,admin')->group(function () {
    Route::get('/requests', [ServiceRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/{serviceRequest}', [ServiceRequestController::class, 'show'])
        ->whereNumber('serviceRequest')
        ->name('requests.show');
    Route::post('/requests', [ServiceRequestController::class, 'store'])->name('requests.store');
});
Route::middleware('role:clerk,admin')->group(function () {
    Route::patch('/requests/{serviceRequest}/status', [ServiceRequestController::class, 'updateStatus'])
        ->whereNumber('serviceRequest')
        ->name('requests.status');
});
