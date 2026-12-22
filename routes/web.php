<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DocumentController;
use App\Models\Event;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $events = Event::query()
        ->whereIn('target_audience', ['all', 'citizens'])
        ->where('date', '>=', now())
        ->orderBy('date')
        ->limit(3)
        ->get();

    return view('welcome', compact('events'));
})->name('home');

Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'ar'], true)) {
        session(['locale' => $locale]);
    }

    return back();
})->name('locale.switch');

// Module routes do not go in this file. Each module has its own file in routes/modules,
// and every file there is loaded inside the auth group below.
// Ownership checks live in the policies (app/Policies), not in the routes.

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function () {
        $user = auth()->user()->load(['role', 'department']);

        return view('dashboard', compact('user'));
    })->name('dashboard');

    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');

    foreach (glob(__DIR__.'/modules/*.php') as $moduleRoutes) {
        Route::group([], $moduleRoutes);
    }
});
