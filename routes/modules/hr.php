<?php

use Illuminate\Support\Facades\Route;

// Employees, attendance and leave (slot F).
// Every route here already requires login (see routes/web.php). Admin is not let in
// automatically, so list it with the other roles. Example:
//   Route::middleware('role:hr_manager,admin')->group(function () {
//       Route::resource('employees', EmployeeController::class);
//   });
