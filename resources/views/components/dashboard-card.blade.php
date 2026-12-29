{{-- One dashboard number: <x-dashboard-card :title="$card->title()" :count="3" :href="$card->url()" />  Without href it is not a link. --}}
@props(['title', 'count', 'href' => null])

@php $classes = 'block bg-white border border-slate-200 rounded-lg p-5 shadow-sm text-start'; @endphp

@if ($href)
    <a href="{{ $href }}"
       {{ $attributes->merge(['class' => "$classes transition-colors hover:border-brand-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"]) }}>
        <span class="block text-sm text-slate-600">{{ $title }}</span>
        <span class="mt-2 block text-3xl font-bold text-slate-900">{{ $count }}</span>
        <span class="mt-3 block text-sm font-medium text-brand-700">{{ __('Open') }}</span>
    </a>
@else
    <div {{ $attributes->merge(['class' => $classes]) }}>
        <span class="block text-sm text-slate-600">{{ $title }}</span>
        <span class="mt-2 block text-3xl font-bold text-slate-900">{{ $count }}</span>
    </div>
@endif
