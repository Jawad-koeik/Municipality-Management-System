<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveRequestController;
use Illuminate\Support\Facades\Route;

// Employees, attendance and leave (slot F).

Route::middleware('role:hr_manager,admin')->group(function () {

    Route::resource('employees', EmployeeController::class);

    Route::get('/attendance/{attendance}/edit', [AttendanceController::class, 'edit'])
        ->name('attendance.edit');

    Route::patch('/attendance/{attendance}/correct', [AttendanceController::class, 'correct'])
        ->name('attendance.correct');

    Route::patch('/leave-requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])
        ->name('leave-requests.approve');

    Route::patch('/leave-requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])
        ->name('leave-requests.reject');
});

Route::middleware('role:admin,hr_manager,finance_officer,urban_planner,clerk')
    ->group(function () {

        Route::get('/attendance', [AttendanceController::class, 'index'])
            ->name('attendance.index');

        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])
            ->name('attendance.check-in');

        Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])
            ->name('attendance.check-out');

        Route::get('/leave-requests', [LeaveRequestController::class, 'index'])
            ->name('leave-requests.index');

        Route::get('/leave-requests/create', [LeaveRequestController::class, 'create'])
            ->name('leave-requests.create');

        Route::post('/leave-requests', [LeaveRequestController::class, 'store'])
            ->name('leave-requests.store');

        Route::get('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'show'])
            ->name('leave-requests.show');

        Route::patch('/leave-requests/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])
            ->name('leave-requests.cancel');
    });
