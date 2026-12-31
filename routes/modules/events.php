<?php

use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

// Events and notices (slot A). Everyone logged in can read them, and EventPolicy hides
// events meant for other people. Only the admin writes them.

Route::middleware('role:admin')->group(function () {
    Route::resource('events', EventController::class)->except(['index', 'show']);
});

Route::resource('events', EventController::class)->only(['index', 'show']);
