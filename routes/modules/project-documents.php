<?php

use App\Http\Controllers\ProjectDocumentController;
use Illuminate\Support\Facades\Route;

Route::post('projects/{project}/documents', [ProjectDocumentController::class, 'store'])
    ->middleware('role:urban_planner,admin')
    ->name('projects.documents.store');
