{{--
    Logo placeholder. Replace the SVG with the official emblem when you have it, e.g.
    <img src="{{ asset('images/logo.svg') }}" alt="{{ __('Municipality logo') }}" {{ $attributes }}>
--}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" role="img" aria-label="{{ __('Municipality logo') }}"
     {{ $attributes->merge(['class' => 'size-10 shrink-0']) }}>
    <title>{{ __('Municipality logo') }}</title>
    <path d="M24 3 42 9v14c0 10.5-7.4 19.3-18 22-10.6-2.7-18-11.5-18-22V9z" fill="var(--color-brand-700)"/>
    <path d="M24 12 15 25h5l-6 8h20l-6-8h5z" fill="#fff"/>
    <rect x="22.5" y="33" width="3" height="5" rx="1" fill="#fff"/>
</svg>
