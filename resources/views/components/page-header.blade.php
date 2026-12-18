{{-- <x-page-header :title="__('Service Requests')"><x-button href="...">{{ __('New') }}</x-button></x-page-header> --}}
@props(['title', 'subtitle' => null])

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 text-start">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-sm text-slate-600 mt-1">{{ $subtitle }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex items-center gap-2">{{ $slot }}</div>
    @endif
</div>
