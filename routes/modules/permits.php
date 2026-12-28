<?php

use App\Http\Controllers\PermitController;
use Illuminate\Support\Facades\Route;

Route::get('/permits/create', [PermitController::class, 'create'])->name('permits.create');
Route::post('/permits', [PermitController::class, 'store'])->name('permits.store');
