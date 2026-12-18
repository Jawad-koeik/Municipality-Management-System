{{-- AR / EN switch. Uses the existing locale.switch route. --}}
@php
    $current = app()->getLocale();
    $languages = [
        'ar' => ['short' => 'AR', 'name' => 'العربية'],
        'en' => ['short' => 'EN', 'name' => 'English'],
    ];
@endphp

<div role="group" aria-label="{{ __('Language') }}"
     {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white p-1 text-sm']) }}>
    <x-icon name="globe" class="size-4 text-slate-400 ms-1" />
    @foreach ($languages as $code => $language)
        @if ($code === $current)
            <span aria-current="true" lang="{{ $code }}" title="{{ $language['name'] }}"
                  class="rounded-md bg-brand-700 px-2.5 py-1 font-semibold text-white">
                <span aria-hidden="true">{{ $language['short'] }}</span>
                <span class="sr-only">{{ $language['name'] }}</span>
            </span>
        @else
            <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" title="{{ $language['name'] }}"
               class="rounded-md px-2.5 py-1 font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                <span aria-hidden="true">{{ $language['short'] }}</span>
                <span class="sr-only">{{ $language['name'] }}</span>
            </a>
        @endif
    @endforeach
</div>
