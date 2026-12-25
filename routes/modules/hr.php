<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

// Employees, attendance and leave (slot F).

Route::middleware('role:hr_manager,admin')->group(function () {

    Route::resource('employees', EmployeeController::class);

    Route::get('/attendance/{attendance}/edit', [AttendanceController::class, 'edit'])
        ->name('attendance.edit');

    Route::patch('/attendance/{attendance}/correct', [AttendanceController::class, 'correct'])
        ->name('attendance.correct');

});

Route::middleware('role:admin,hr_manager,finance_officer,urban_planner,clerk')
    ->group(function () {

        Route::get('/attendance', [AttendanceController::class, 'index'])
            ->name('attendance.index');

        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])
            ->name('attendance.check-in');

        Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])
            ->name('attendance.check-out');

    });
