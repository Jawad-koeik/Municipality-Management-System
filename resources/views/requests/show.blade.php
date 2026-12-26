@extends('layouts.app')

@section('content')
    <x-page-header :title="__('Request #:number', ['number' => $serviceRequest->id])" />

    <x-card class="space-y-3">
        <x-status-badge :status="$serviceRequest->status" />
        <p>{{ __('Request Type') }}: {{ __(Str::headline($serviceRequest->type)) }}</p>
        <p>{{ __('Submitted on') }}: {{ $serviceRequest->submission_date->format('Y-m-d H:i') }}</p>
        <p dir="auto">{{ $serviceRequest->description }}</p>

        @foreach ($serviceRequest->documents as $document)
            <a href="{{ route('documents.download', $document) }}" class="block underline">{{ $document->original_name }}</a>
        @endforeach
    </x-card>
    <x-card :title="__('Status History')" class="mt-6">
    <x-status-history :record="$serviceRequest" />
</x-card>
@endsection
