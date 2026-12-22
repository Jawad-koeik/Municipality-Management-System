<?php

use Illuminate\Support\Facades\Route;

// Projects and tasks (slot E).
// Every route here already requires login (see routes/web.php). Admin is not let in
// automatically, so list it with the other roles. Example:
//   Route::middleware('role:urban_planner,admin')->group(function () {
//       Route::resource('projects', ProjectController::class);
//   });
