<?php

use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:urban_planner,admin')->group(function () {
    Route::post('projects/{project}/status', [ProjectController::class, 'updateStatus'])
        ->name('projects.status');

    Route::resource('projects', ProjectController::class);
});
