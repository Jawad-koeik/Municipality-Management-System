@extends('layouts.app')

@section('title', __('Events & Public Notices'))

@section('content')

@php
    $monthName = $month->locale(app()->getLocale())->translatedFormat('F Y');
@endphp

<div class="space-y-6">

    <x-page-header :title="__('Events & Public Notices')">
        @can('create', App\Models\Event::class)
            <x-button :href="route('events.create')">{{ __('Add Event') }}</x-button>
        @endcan
    </x-page-header>

    <x-card>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">{{ $monthName }}</h2>

            <div class="flex flex-wrap gap-2">
                <x-button variant="secondary" size="sm" :href="route('events.index', ['month' => $month->subMonth()->format('Y-m')])">
                    {{ __('Previous month') }}
                </x-button>
                <x-button variant="secondary" size="sm" :href="route('events.index')">
                    {{ __('This month') }}
                </x-button>
                <x-button variant="secondary" size="sm" :href="route('events.index', ['month' => $month->addMonth()->format('Y-m')])">
                    {{ __('Next month') }}
                </x-button>
            </div>
        </div>

        <x-event-calendar :month="$month" :events="$events" />
    </x-card>

    <x-card :title="__('Events in :month', ['month' => $monthName])">
        @if ($events->isEmpty())
            <x-empty-state :message="__('No events this month.')" />
        @else
            <ul class="divide-y divide-slate-200">
                @foreach ($events as $event)
                    <x-event-item :event="$event" :href="route('events.show', $event)" />
                @endforeach
            </ul>
        @endif
    </x-card>

</div>

@endsection
