<?php

use Illuminate\Support\Facades\Route;

// Service requests (slot B).
// Every route here already requires login (see routes/web.php). Admin is not let in
// automatically, so list it with the other roles. Example:
//   Route::middleware('role:citizen,clerk,admin')->group(function () {
//       Route::resource('requests', ServiceRequestController::class)->only(['index', 'create', 'store', 'show']);
//   });
