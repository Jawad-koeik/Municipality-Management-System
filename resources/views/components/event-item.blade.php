{{-- One row of the upcoming events list. <x-event-item :event="$event" /> --}}
@props(['event'])

@php
    $date = $event->date->locale(app()->getLocale());
@endphp

<li {{ $attributes->merge(['class' => 'flex gap-5 p-5 text-start']) }}>
    <time datetime="{{ $event->date->toIso8601String() }}"
          class="flex size-16 shrink-0 flex-col items-center justify-center rounded-lg bg-brand-50 text-brand-800">
        <span class="text-xl font-bold leading-none">{{ $date->translatedFormat('j') }}</span>
        <span class="mt-1 text-xs font-medium leading-none">{{ $date->translatedFormat('M') }}</span>
    </time>
    <div class="min-w-0">
        <h3 dir="auto" class="font-semibold text-slate-900">{{ $event->title }}</h3>
        <p class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
            <x-icon name="clock" class="size-3.5" />
            <span dir="ltr">{{ $event->date->format('H:i') }}</span>
        </p>
        @if ($event->description)
            <p dir="auto" class="mt-2 text-sm text-slate-600">{{ Str::limit($event->description, 160) }}</p>
        @endif
    </div>
</li>
