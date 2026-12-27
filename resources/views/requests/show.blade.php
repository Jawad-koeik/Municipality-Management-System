@extends('layouts.app')

@section('content')
   <x-page-header :title="__('Request #:number', ['number' => $serviceRequest->id])">
    <x-button variant="secondary" :href="route('requests.index')">{{ __('Back to requests') }}</x-button>
</x-page-header>

    <x-card class="space-y-3">
        <x-status-badge :status="$serviceRequest->status" />
        <p>{{ __('Request Type') }}: {{ __(Str::headline($serviceRequest->type)) }}</p>
        <p>{{ __('Submitted on') }}: {{ $serviceRequest->submission_date->format('Y-m-d H:i') }}</p>
        <p dir="auto">{{ $serviceRequest->description }}</p>

        @foreach ($serviceRequest->documents as $document)
            <a href="{{ route('documents.download', $document) }}" class="block underline">{{ $document->original_name }}</a>
        @endforeach
    </x-card>
    @if ($serviceRequest->rejection_reason)
    <x-alert type="error" class="mt-6">{{ __('Rejection reason') }}: {{ $serviceRequest->rejection_reason }}</x-alert>
@endif

@can('updateStatus', $serviceRequest)
    <x-card :title="__('Review Request')" class="mt-6">
        <p>{{ $serviceRequest->citizen?->user?->name }} — <span dir="ltr">{{ $serviceRequest->citizen?->contact }}</span></p>

        @php $next = App\Models\ServiceRequest::STATUS_TRANSITIONS[$serviceRequest->status] ?? []; @endphp

        @if ($next)
            <form method="POST" action="{{ route('requests.status', $serviceRequest) }}" class="space-y-4 mt-4">
                @csrf
                @method('PATCH')
                <x-select name="status" :label="__('New status')" required
                    :options="collect($next)->mapWithKeys(fn ($s) => [$s => __(Str::headline($s))])->all()" />
                <x-textarea name="note" :label="__('Note to the citizen')" />
                <x-button>{{ __('Update Status') }}</x-button>
            </form>
        @endif
    </x-card>
@endcan
    <x-card :title="__('Status History')" class="mt-6">
    <x-status-history :record="$serviceRequest" />
</x-card>
@endsection
