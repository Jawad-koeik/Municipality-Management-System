<?php

use Illuminate\Support\Facades\Route;

// Permits (slot C).
// Every route here already requires login (see routes/web.php). Admin is not let in
// automatically, so list it with the other roles. Example:
//   Route::middleware('role:citizen,clerk,admin')->group(function () {
//       Route::resource('permits', PermitController::class)->only(['index', 'create', 'store', 'show']);
//   });
