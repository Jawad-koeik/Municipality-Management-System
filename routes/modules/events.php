<?php

use Illuminate\Support\Facades\Route;

// Events and notices.
// Every route here already requires login (see routes/web.php). Admin is not let in
// automatically, so list it with the other roles. Example:
//   Route::middleware('role:admin')->group(function () {
//       Route::resource('events', EventController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
//   });
