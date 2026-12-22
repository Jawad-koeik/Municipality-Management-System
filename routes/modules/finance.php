<?php

use Illuminate\Support\Facades\Route;

// Bills, payments and receipts (slot D).
// Every route here already requires login (see routes/web.php). Admin is not let in
// automatically, so list it with the other roles. Example:
//   Route::middleware('role:citizen,finance_officer,admin')->group(function () {
//       Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);
//   });
