@extends('layouts.app')

@section('title', $event->title)

@section('content')

<x-page-header :title="$event->title">
    <x-button variant="secondary" :href="route('events.index', ['month' => $event->date->format('Y-m')])">
        {{ __('Back') }}
    </x-button>

    @can('update', $event)
        <x-button :href="route('events.edit', $event)">{{ __('Edit') }}</x-button>
    @endcan

    @can('delete', $event)
        <form method="POST"
              action="{{ route('events.destroy', $event) }}"
              data-confirm="{{ __('Are you sure you want to delete this event?') }}"
              onsubmit="return confirm(this.dataset.confirm)">
            @csrf
            @method('DELETE')
            <x-button variant="danger">{{ __('Delete') }}</x-button>
        </form>
    @endcan
</x-page-header>

<x-card>
    <dl class="mb-6 grid gap-4 border-b border-slate-200 pb-6 text-sm sm:grid-cols-3">
        <div>
            <dt class="text-slate-500">{{ __('Date and time') }}</dt>
            <dd class="mt-1 font-medium text-slate-900">
                {{ $event->date->locale(app()->getLocale())->translatedFormat('l j F Y') }}
                — <span dir="ltr">{{ $event->date->format('H:i') }}</span>
            </dd>
        </div>
        <div>
            <dt class="text-slate-500">{{ __('Who is it for?') }}</dt>
            <dd class="mt-1 font-medium text-slate-900">{{ $event->audienceLabel() }}</dd>
        </div>
        @if ($event->department)
            <div>
                <dt class="text-slate-500">{{ __('Department') }}</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $event->department->label() }}</dd>
            </div>
        @endif
    </dl>

    <p dir="auto" class="whitespace-pre-line break-words text-slate-700">{{ $event->description }}</p>
</x-card>

@endsection
