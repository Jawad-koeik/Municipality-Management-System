@extends('layouts.app')

@section('title', __('Permit Details'))

@section('content')
    @php
        $typeLabels = [
            'business' => __('Business Permit'),
            'construction' => __('Construction Permit'),
            'vehicle' => __('Vehicle Permit'),
            'event' => __('Event Permit'),
        ];
        $typeLabel = $typeLabels[$permit->type] ?? __(ucfirst($permit->type));
    @endphp

    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <a href="{{ route('permits.index') }}"
               class="text-sm font-medium text-slate-600 hover:text-slate-900">
                {{ __('Back to My Permits') }}
            </a>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                <div class="text-start">
                    <h1 class="text-2xl font-bold text-slate-900">
                        {{ $typeLabel }}
                    </h1>
                    <p class="mt-0.5 text-sm text-slate-500">
                        {{ __('Permit #:id', ['id' => $permit->id]) }}
                    </p>
                </div>

                <x-status-badge :status="$permit->status" />
            </div>
        </div>

        @if ($permit->status === 'rejected')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-start" role="alert">
                <p class="text-sm font-semibold text-red-900">
                    {{ __('Rejection Reason') }}
                </p>
                <p class="mt-1 text-sm text-red-800">
                    {{ $rejectionReason ?: __('No rejection reason provided.') }}
                </p>
            </div>
        @endif

        <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm text-start">
                <div>
                    <dt class="font-medium text-slate-500">{{ __('Permit Type') }}</dt>
                    <dd class="mt-1 text-slate-900">{{ $typeLabel }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-500">{{ __('Status') }}</dt>
                    <dd class="mt-1"><x-status-badge :status="$permit->status" /></dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-500">{{ __('Issue Date') }}</dt>
                    <dd class="mt-1 text-slate-900">{{ $permit->issue_date?->format('Y-m-d') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-500">{{ __('Expiry Date') }}</dt>
                    <dd class="mt-1 text-slate-900">{{ $permit->expiry_date?->format('Y-m-d') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-500">{{ __('Submitted On') }}</dt>
                    <dd class="mt-1 text-slate-900">{{ $permit->created_at?->format('Y-m-d') ?? '—' }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm text-start">
            <h2 class="text-base font-semibold text-slate-900">
                {{ __('Supporting Documents') }}
            </h2>

            @if ($permit->documents->isEmpty())
                <p class="mt-3 text-sm text-slate-500">
                    {{ __('No documents uploaded.') }}
                </p>
            @else
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($permit->documents as $document)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-2.5">
                            <span class="text-slate-800 break-all">{{ $document->original_name }}</span>
                            <a href="{{ route('documents.download', $document) }}"
                               class="rounded border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                {{ __('Download') }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm text-start">
            <h2 class="mb-4 text-base font-semibold text-slate-900">
                {{ __('Status History') }}
            </h2>

            <x-status-history :record="$permit" />
        </div>
    </div>
@endsection