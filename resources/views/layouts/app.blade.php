<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', __('Municipality Management System'))</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=cairo:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 text-slate-900 antialiased min-h-screen font-sans">
        @php
            /*
             * Main navigation. Each module adds ONE line here. A link only shows when
             * its route exists (so unfinished modules stay hidden) and the user has
             * one of the roles. Admin sees everything.
             */
            $navItems = [
                ['route' => 'requests.index', 'label' => 'Service Requests', 'roles' => ['citizen', 'clerk']],
                ['route' => 'permits.index', 'label' => 'Permits', 'roles' => ['citizen', 'clerk']],
                ['route' => 'payments.index', 'label' => 'Payments', 'roles' => ['citizen', 'finance_officer']],
                ['route' => 'projects.index', 'label' => 'Projects', 'roles' => ['urban_planner']],
                ['route' => 'my-tasks.index', 'label' => 'My Tasks', 'roles' => \App\Models\Role::STAFF],
                ['route' => 'employees.index', 'label' => 'Employees', 'roles' => ['hr_manager']],
                ['route' => 'attendance.index', 'label' => 'Attendance', 'roles' => ['hr_manager', 'finance_officer', 'urban_planner', 'clerk']],
                ['route' => 'leave-requests.index', 'label' => 'Leave Requests', 'roles' => ['hr_manager', 'finance_officer', 'urban_planner', 'clerk']],
                ['route' => 'events.index', 'label' => 'Events', 'roles' => ['*']],
                ['route' => 'reports.index', 'label' => 'Reports', 'roles' => ['finance_officer', 'urban_planner', 'hr_manager']],
                ['route' => 'staff.index', 'label' => 'Staff Accounts', 'roles' => []], // admin only
            ];
            $currentUser = auth()->user();
            $visibleNav = $currentUser ? array_filter($navItems, fn ($item) => Route::has($item['route'])
                && ($item['roles'] === ['*'] || $currentUser->isAdmin() || $currentUser->hasRole($item['roles']))) : [];
        @endphp

        <div class="min-h-screen flex flex-col">
            <header class="bg-white border-b border-slate-200">
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="text-lg font-bold text-slate-900">
                        {{ __('Municipality Management System') }}
                    </a>

                    <nav class="flex flex-wrap items-center gap-4 text-sm">
                        @if (app()->getLocale() === 'ar')
                            <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100" lang="en">
                                English
                            </a>
                        @else
                            <a href="{{ route('locale.switch', 'ar') }}" class="px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-100" lang="ar">
                                العربية
                            </a>
                        @endif

                        @auth
                            <span class="text-slate-500 hidden sm:inline">{{ $currentUser->name }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded bg-slate-200 text-slate-800 hover:bg-slate-300 cursor-pointer">
                                    {{ __('Log out') }}
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="text-slate-700 hover:text-slate-900">
                                {{ __('Log in') }}
                            </a>
                            <a href="{{ route('register') }}" class="px-3 py-1.5 rounded bg-slate-900 text-white hover:bg-slate-800">
                                {{ __('Register') }}
                            </a>
                        @endauth
                    </nav>
                </div>

                @auth
                    <nav class="px-6 flex flex-wrap gap-1 text-sm border-t border-slate-100" aria-label="{{ __('Main navigation') }}">
                        <a href="{{ route('dashboard') }}"
                           class="px-3 py-2.5 border-b-2 {{ request()->routeIs('dashboard') ? 'border-slate-900 text-slate-900 font-medium' : 'border-transparent text-slate-600 hover:text-slate-900' }}">
                            {{ __('Dashboard') }}
                        </a>

                        @foreach ($visibleNav as $item)
                            @php $active = request()->routeIs(Str::beforeLast($item['route'], '.').'.*'); @endphp

                            <a href="{{ route($item['route']) }}"
                               class="px-3 py-2.5 border-b-2 {{ $active ? 'border-slate-900 text-slate-900 font-medium' : 'border-transparent text-slate-600 hover:text-slate-900' }}">
                                {{ __($item['label']) }}
                            </a>
                        @endforeach
                    </nav>
                @endauth
            </header>

            <main class="flex-1 container mx-auto px-6 py-8">
                <x-flash />

                @yield('content')
            </main>

            <footer class="px-6 py-4 text-xs text-slate-500 border-t border-slate-200 bg-white">
                © {{ date('Y') }} {{ __('Municipality Management System') }}
            </footer>
        </div>
    </body>
</html>