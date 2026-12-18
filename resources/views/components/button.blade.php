{{--
    <x-button>Save</x-button>, <x-button variant="secondary" href="...">Cancel</x-button>
    Variants: primary, secondary, danger, brand, outline. Sizes: sm, md (default), lg.
--}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'submit', 'size' => 'md'])

@php
    $classes = 'inline-flex items-center justify-center gap-2 font-medium cursor-pointer transition-colors disabled:opacity-50 '
        .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 '
        .([
            'sm' => 'py-1.5 px-3 text-sm rounded-md',
            'md' => 'py-2 px-4 text-sm rounded-md',
            'lg' => 'py-3 px-6 text-base rounded-lg',
        ][$size] ?? '').' '
        .([
            'primary' => 'bg-slate-900 text-white hover:bg-slate-800',
            'secondary' => 'bg-white text-slate-800 border border-slate-300 hover:bg-slate-50',
            'danger' => 'bg-red-600 text-white hover:bg-red-700',
            'brand' => 'bg-brand-700 text-white shadow-sm hover:bg-brand-800',
            'outline' => 'bg-white text-brand-800 border border-brand-200 hover:bg-brand-50 hover:border-brand-300',
        ][$variant] ?? '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
