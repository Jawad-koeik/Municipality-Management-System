<?php

namespace App\Http\Controllers;

use App\Dashboard\DashboardCards;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardCards $cards): View
    {
        $user = $request->user()->load(['role', 'department']);

        return view('dashboard', [
            'user' => $user,
            'cards' => $cards->visibleTo($user),
            'notifications' => $user->notifications()->limit(5)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
