<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

Route::middleware('role:urban_planner,admin')->group(function () {
    Route::post('projects/{project}/status', [ProjectController::class, 'updateStatus'])
        ->name('projects.status');

    Route::resource('projects', ProjectController::class);
    Route::resource('projects.tasks', TaskController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->scoped(['task' => 'id']);
});

Route::middleware('role:'.implode(',', Role::STAFF))->group(function () {
    Route::get('my-tasks', [TaskController::class, 'index'])->name('my-tasks.index');
    Route::patch('my-tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('my-tasks.status');
});
