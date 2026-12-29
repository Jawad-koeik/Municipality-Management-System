@extends('layouts.app')

@section('title', __('Add Event'))

@section('content')

<x-page-header :title="__('Add Event')" :subtitle="__('It is published and its audience is notified as soon as you save.')" />

<x-card>
    <form method="POST" action="{{ route('events.store') }}" class="space-y-5">
        @csrf

        @include('events._form')

        <div class="flex flex-wrap gap-3">
            <x-button>{{ __('Publish') }}</x-button>
            <x-button variant="secondary" :href="route('events.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-card>

@endsection
