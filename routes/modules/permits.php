<?php

use App\Http\Controllers\PermitController;
use Illuminate\Support\Facades\Route;

Route::get('/permits', [PermitController::class, 'index'])->name('permits.index');
Route::get('/permits/create', [PermitController::class, 'create'])->name('permits.create');
Route::post('/permits', [PermitController::class, 'store'])->name('permits.store');
Route::get('/permits/{permit}', [PermitController::class, 'show'])->name('permits.show');
