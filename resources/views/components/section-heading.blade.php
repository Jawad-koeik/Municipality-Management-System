{{-- <x-section-heading id="services-title" :eyebrow="__('Services')" :title="__('Our services')">Optional intro</x-section-heading> --}}
@props(['title', 'eyebrow' => null, 'id' => null])

<div {{ $attributes->merge(['class' => 'max-w-2xl text-start']) }}>
    @if ($eyebrow)
        <p class="text-sm font-semibold text-brand-700">{{ $eyebrow }}</p>
    @endif
    <h2 @if ($id) id="{{ $id }}" @endif class="mt-1 text-2xl font-bold leading-snug text-slate-900 sm:text-3xl">{{ $title }}</h2>
    @if ($slot->isNotEmpty())
        <p class="mt-3 text-slate-600">{{ $slot }}</p>
    @endif
</div>
