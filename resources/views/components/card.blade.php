@props(['title' => null])

<div {{ $attributes->merge(['class' => 'bg-white border border-slate-200 rounded-lg p-6 shadow-sm']) }}>
    @if ($title)
        <h2 class="text-lg font-semibold text-slate-900 mb-4 text-start">{{ $title }}</h2>
    @endif

    {{ $slot }}
</div>
