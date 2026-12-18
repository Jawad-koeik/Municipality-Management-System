{{--
    Public site footer with contact details and links.
    The contact values below are PLACEHOLDERS: replace them with the municipality's real details.
--}}
@props([
    'phone' => '+961 1 000 000',
    'email' => 'contact@municipality.local',
])

<footer id="contact" class="scroll-mt-24 bg-slate-900 text-slate-300">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
        <div class="lg:col-span-2">
            <div class="flex items-center gap-3">
                <x-logo />
                <p class="font-bold text-white">{{ __('Municipality Management System') }}</p>
            </div>
            <p class="mt-4 max-w-md text-sm text-slate-400">
                {{ __('One place to request services, apply for permits, pay bills and follow municipal news.') }}
            </p>
        </div>

        <div>
            <h2 class="text-sm font-semibold text-white">{{ __('Contact us') }}</h2>
            <ul class="mt-4 space-y-3 text-sm">
                <li class="flex items-start gap-3">
                    <x-icon name="map-pin" class="mt-0.5 size-5 text-brand-300" />
                    <span>{{ __('Municipality building, main street') }}</span>
                </li>
                <li class="flex items-start gap-3">
                    <x-icon name="phone" class="mt-0.5 size-5 text-brand-300" />
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" dir="ltr"
                       class="rounded hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300">
                        {{ $phone }}
                    </a>
                </li>
                <li class="flex items-start gap-3">
                    <x-icon name="mail" class="mt-0.5 size-5 text-brand-300" />
                    <a href="mailto:{{ $email }}" dir="ltr"
                       class="rounded break-all hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300">
                        {{ $email }}
                    </a>
                </li>
                <li class="flex items-start gap-3">
                    <x-icon name="clock" class="mt-0.5 size-5 text-brand-300" />
                    <span>{{ __('Monday to Friday, 8:00 to 14:00') }}</span>
                </li>
            </ul>
        </div>

        <nav aria-labelledby="footer-links-heading">
            <h2 id="footer-links-heading" class="text-sm font-semibold text-white">{{ __('Quick links') }}</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @php
                    $links = [
                        ['href' => route('home').'#services', 'label' => __('Our services')],
                        ['href' => route('home').'#how-it-works', 'label' => __('How it works')],
                        ['href' => route('home').'#events', 'label' => __('Events')],
                        ['href' => route('login'), 'label' => __('Log in')],
                        ['href' => route('register'), 'label' => __('Create a citizen account')],
                    ];
                @endphp
                @foreach ($links as $link)
                    <li>
                        <a href="{{ $link['href'] }}"
                           class="rounded hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300">
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>

    <div class="border-t border-slate-800">
        <p class="mx-auto max-w-7xl px-4 py-5 text-xs text-slate-400 sm:px-6 lg:px-8">
            © {{ date('Y') }} {{ __('Municipality Management System') }}. {{ __('All rights reserved.') }}
        </p>
    </div>
</footer>
