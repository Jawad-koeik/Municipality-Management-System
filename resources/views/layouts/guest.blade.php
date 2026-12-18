{{--
    Layout for public pages (home, login, register).
    Pages that draw their own full-width sections add:  @section('full-width', true)
    Other pages get a centred container with padding.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="{{ __('Request certificates, apply for permits, pay municipal bills and follow every step online, without visiting the municipality.') }}">

        <title>@yield('title', __('Municipality Management System'))</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=cairo:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
        <a href="#main"
           class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-brand-800 focus:shadow-lg focus:outline-2 focus:outline-brand-600">
            {{ __('Skip to main content') }}
        </a>

        <div class="flex min-h-screen flex-col">
            <x-site-header />

            <main id="main" class="flex-1">
                @hasSection('full-width')
                    @if (session('success') || session('status') || session('error'))
                        <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8"><x-flash /></div>
                    @endif
                    @yield('content')
                @else
                    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                        <x-flash />
                        @yield('content')
                    </div>
                @endif
            </main>

            <x-site-footer />
        </div>
    </body>
</html>
