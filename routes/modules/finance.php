<?php

use App\Http\Controllers\Finance\BillController;
use App\Http\Controllers\Finance\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('finance')->name('finance.')->group(function () {
    Route::get('/bills', [BillController::class, 'index'])->name('bills.index');
    Route::get('/bills/create', [BillController::class, 'create'])->name('bills.create');
    Route::post('/bills', [BillController::class, 'store'])->name('bills.store');
    Route::get('/bills/{bill}/edit', [BillController::class, 'edit'])->name('bills.edit');
    Route::put('/bills/{bill}', [BillController::class, 'update'])->name('bills.update');
    Route::patch('/bills/{bill}/cancel', [BillController::class, 'cancel'])->name('bills.cancel');
});

// Online payments: route names must match what the layout expects (`payments.index`).
Route::middleware('auth')->prefix('payments')->name('payments.')->group(function () {
    Route::get('/', [PaymentController::class, 'index'])->name('index');
    Route::post('/bills/{bill}/pay', [PaymentController::class, 'store'])->name('pay');
});
