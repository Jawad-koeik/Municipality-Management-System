@extends('layouts.app')

@section('title', __('Edit Event'))

@section('content')

<x-page-header :title="__('Edit Event')" />

<x-card>
    <form method="POST" action="{{ route('events.update', $event) }}" class="space-y-5">
        @csrf
        @method('PUT')

        @include('events._form')

        <div class="flex flex-wrap gap-3">
            <x-button>{{ __('Save') }}</x-button>
            <x-button variant="secondary" :href="route('events.show', $event)">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-card>

@endsection
