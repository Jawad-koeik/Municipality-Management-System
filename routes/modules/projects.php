<?php

use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:urban_planner,admin')->group(function () {
    Route::resource('projects', ProjectController::class);
});
