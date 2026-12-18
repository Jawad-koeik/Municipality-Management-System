{{-- Public site header: logo + name at the start side, language switch and account buttons at the end side. --}}
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}"
           class="flex items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
            <x-logo />
            <span class="flex flex-col text-start">
                <span class="text-sm font-bold leading-snug text-slate-900 sm:text-base">{{ __('Municipality Management System') }}</span>
                <span class="hidden text-xs leading-snug text-slate-500 sm:block">{{ __('Official e-services portal') }}</span>
            </span>
        </a>

        <div class="flex w-full items-center justify-between gap-3 sm:w-auto sm:justify-end">
            <x-language-switch />

            <div class="flex items-center gap-2">
                @auth
                    <x-button :href="route('dashboard')" variant="brand" size="sm">{{ __('Go to dashboard') }}</x-button>
                @else
                    <x-button :href="route('login')" variant="outline" size="sm">{{ __('Log in') }}</x-button>
                    <x-button :href="route('register')" variant="brand" size="sm">{{ __('Register') }}</x-button>
                @endauth
            </div>
        </div>
    </div>
</header>
