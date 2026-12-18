@extends('layouts.guest')

@section('full-width', true)

@php
    // Online services need an account: guests go to log in, signed-in users to their dashboard.
    $serviceHref = auth()->check() ? route('dashboard') : route('login');

    $services = [
        ['icon' => 'users', 'title' => __('Citizen Services'), 'text' => __('Certificates, service requests, and complaints.'), 'href' => $serviceHref],
        ['icon' => 'shield-check', 'title' => __('Permits & Licensing'), 'text' => __('Business, construction, vehicle, and event permits.'), 'href' => $serviceHref],
        ['icon' => 'banknote', 'title' => __('Finance & Billing'), 'text' => __('Property taxes, utility bills, and payment receipts.'), 'href' => $serviceHref],
        ['icon' => 'building', 'title' => __('Projects'), 'text' => __('Follow municipal infrastructure projects and their progress.'), 'href' => $serviceHref],
        ['icon' => 'calendar', 'title' => __('Events'), 'text' => __('Municipal announcements and community calendar.'), 'href' => '#events'],
        ['icon' => 'phone', 'title' => __('Contact us'), 'text' => __('Reach the municipality by phone, email or in person.'), 'href' => '#contact'],
    ];
@endphp

@section('content')
    {{-- Hero --}}
    <section aria-labelledby="hero-title" class="relative overflow-hidden bg-linear-to-b from-brand-50 via-white to-slate-50">
        <div class="bg-dots pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-5 lg:px-8">
            <div class="text-start lg:col-span-3">
                <p class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white px-3 py-1 text-xs font-medium text-brand-800">
                    <span class="size-2 rounded-full bg-brand-500" aria-hidden="true"></span>
                    {{ __('Official e-services portal') }}
                </p>

                <h1 id="hero-title" class="mt-6 text-4xl font-bold leading-tight text-slate-900 sm:text-5xl">
                    {{ __('Your municipality services, online') }}
                </h1>

                <p class="mt-5 max-w-2xl text-lg text-slate-600">
                    {{ __('Request certificates, apply for permits, pay municipal bills and follow every step online, without visiting the municipality.') }}
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <x-button :href="route('dashboard')" variant="brand" size="lg">
                            {{ __('Go to dashboard') }}
                            <x-icon name="arrow" class="size-5" />
                        </x-button>
                    @else
                        <x-button :href="route('register')" variant="brand" size="lg">
                            {{ __('Create a citizen account') }}
                            <x-icon name="arrow" class="size-5" />
                        </x-button>
                        <x-button :href="route('login')" variant="outline" size="lg">{{ __('Log in') }}</x-button>
                    @endauth
                </div>
            </div>

            {{-- Illustration: a sample request being tracked (decorative). --}}
            <div class="hidden lg:col-span-2 lg:block" aria-hidden="true">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-brand-900/5">
                    <div class="flex items-center justify-between gap-4">
                        <div class="text-start">
                            <p class="text-xs text-slate-500">{{ __('Sample request') }}</p>
                            <p class="mt-1 font-semibold text-slate-900">{{ __('Residence certificate') }}</p>
                        </div>
                        <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-800">{{ __('Approved') }}</span>
                    </div>
                    <ol class="mt-6 space-y-4">
                        @foreach ([__('Submitted'), __('Under Review'), __('Approved')] as $step)
                            <li class="flex items-center gap-3 text-sm text-slate-700">
                                <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-white">
                                    <x-icon name="check" class="size-4" />
                                </span>
                                {{ $step }}
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- Services --}}
    <section id="services" aria-labelledby="services-title" class="scroll-mt-24 py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-section-heading id="services-title" :eyebrow="__('Services')" :title="__('Our services')">
                {{ __('Everything you need from the municipality, in one place.') }}
            </x-section-heading>

            <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <x-service-card :icon="$service['icon']" :title="$service['title']" :href="$service['href']">
                        {{ $service['text'] }}
                    </x-service-card>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how-it-works" aria-labelledby="how-title" class="scroll-mt-24 border-y border-slate-200 bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-section-heading id="how-title" :eyebrow="__('How it works')" :title="__('Three simple steps')" />

            <ol class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-3">
                <x-step-card :number="1" icon="user-plus" :title="__('Create your account')">
                    {{ __('Register once with your national ID and contact details.') }}
                </x-step-card>
                <x-step-card :number="2" icon="clipboard" :title="__('Submit your request')">
                    {{ __('Choose a service, fill in the form and attach your documents.') }}
                </x-step-card>
                <x-step-card :number="3" icon="activity" :title="__('Track every step')">
                    {{ __('Follow the status online and get notified when it changes.') }}
                </x-step-card>
            </ol>
        </div>
    </section>

    {{-- Upcoming events --}}
    <section id="events" aria-labelledby="events-title" class="scroll-mt-24 py-16 sm:py-20">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
            <x-section-heading id="events-title" :eyebrow="__('Events')" :title="__('Upcoming events & public notices')">
                {{ __('Meetings, campaigns and announcements from the municipality.') }}
            </x-section-heading>

            <div class="lg:col-span-2">
                @if ($events->isEmpty())
                    <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <x-icon name="calendar" class="size-8 text-slate-400" />
                        <p class="text-sm text-slate-500">{{ __('No upcoming events.') }}</p>
                    </div>
                @else
                    <ul class="divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        @foreach ($events as $event)
                            <x-event-item :event="$event" />
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>
@endsection
