@extends('layouts.app')

@section('content')
    <x-page-header :title="__('Service Requests')">
        @can('create', App\Models\ServiceRequest::class)
            <x-button :href="route('requests.create')">{{ __('New Request') }}</x-button>
        @endcan
    </x-page-header>
@unless (auth()->user()->isCitizen())
    <form method="GET" action="{{ route('requests.index') }}" class="grid gap-3 md:grid-cols-5 mb-6 items-end">
        <x-input name="search" :label="__('Name or reference number')" :value="request('search')" />
        <x-select name="status" :label="__('Status')" :placeholder="__('All')" :value="request('status')"
            :options="collect(App\Models\ServiceRequest::STATUS_TRANSITIONS)->keys()->mapWithKeys(fn ($s) => [$s => __(Str::headline($s))])->all()" />
        <x-select name="type" :label="__('Request Type')" :placeholder="__('All')" :value="request('type')"
            :options="collect(App\Models\ServiceRequest::TYPES)->mapWithKeys(fn ($t) => [$t => __(Str::headline($t))])->all()" />
        <x-input name="date" type="date" :label="__('Date')" :value="request('date')" />
        <x-button>{{ __('Filter') }}</x-button>
    </form>
@endunless
    @forelse ($serviceRequests as $serviceRequest)
        <x-card class="mb-3">
            <a href="{{ route('requests.show', $serviceRequest) }}" class="flex flex-wrap justify-between gap-2">
                <span class="font-medium">#{{ $serviceRequest->id }} — {{ __(Str::headline($serviceRequest->type)) }}</span>
                <span>{{ $serviceRequest->citizen?->user?->name }}</span>
                <span>{{ $serviceRequest->submission_date->format('Y-m-d') }}</span>
                <x-status-badge :status="$serviceRequest->status" />
            </a>
        </x-card>
    @empty
        <x-empty-state :message="__('No requests yet.')" />
    @endforelse

    {{ $serviceRequests->links() }}
@endsection