<?php

use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

// Staff login accounts, admin only (slot A). The employee record for an account
// is created on the HR screen (routes/modules/hr.php).

Route::middleware('role:admin')->group(function () {
    Route::resource('staff', StaffController::class)
        ->parameters(['staff' => 'user'])
        ->only(['index', 'create', 'store', 'edit', 'update']);
});
