<?php

use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

// Employees, attendance and leave (slot F).
Route::middleware('role:hr_manager,admin')->group(function () {
    Route::resource('employees', EmployeeController::class);
});
