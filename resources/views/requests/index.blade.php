@extends('layouts.app')

@section('content')
    <x-page-header :title="__('Service Requests')">
        @can('create', App\Models\ServiceRequest::class)
            <x-button :href="route('requests.create')">{{ __('New Request') }}</x-button>
        @endcan
    </x-page-header>

    @forelse ($serviceRequests as $serviceRequest)
        <x-card class="mb-3">
            <a href="{{ route('requests.show', $serviceRequest) }}" class="flex flex-wrap justify-between gap-2">
                <span class="font-medium">#{{ $serviceRequest->id }} — {{ __(Str::headline($serviceRequest->type)) }}</span>
                <span>{{ $serviceRequest->submission_date->format('Y-m-d') }}</span>
                <x-status-badge :status="$serviceRequest->status" />
            </a>
        </x-card>
    @empty
        <x-empty-state :message="__('No requests yet.')" />
    @endforelse

    {{ $serviceRequests->links() }}
@endsection