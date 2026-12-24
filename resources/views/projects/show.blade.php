@extends('layouts.app')

@section('content')
    <x-page-header
        :title="$project->name"
        :description="__('Project Details')"
    >
        <x-slot:actions>
            <a href="{{ route('projects.edit', $project) }}"
               class="rounded-lg bg-green-700 px-4 py-2 text-white hover:bg-green-800">
                {{ __('Edit Project') }}
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 md:grid-cols-2">
        <x-card>
            <h2 class="mb-4 text-lg font-semibold">{{ __('Project Information') }}</h2>

            <dl class="space-y-3">
                <div>
                    <dt class="text-sm text-gray-500">{{ __('Department') }}</dt>
                    <dd class="font-medium">{{ $project->department?->name ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">{{ __('Budget') }}</dt>
                    <dd class="font-medium">{{ number_format((float) $project->budget, 2) }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">{{ __('Start Date') }}</dt>
                    <dd class="font-medium">{{ $project->start_date?->format('Y-m-d') }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">{{ __('End Date') }}</dt>
                    <dd class="font-medium">{{ $project->end_date?->format('Y-m-d') ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">{{ __('Status') }}</dt>
                    <dd><x-status-badge :status="$project->status" /></dd>
                </div>
            </dl>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-lg font-semibold">{{ __('Project Tasks') }}</h2>

            @forelse ($project->tasks as $task)
                <div class="border-b py-3 last:border-0">
                    <p class="font-medium">{{ $task->title }}</p>
                    <p class="text-sm text-gray-500">
                        {{ __('Assignee') }}:
                        {{ $task->assignee?->name ?? '-' }}
                    </p>
                    <p class="text-sm text-gray-500">
                        {{ __('Status') }}: {{ __(ucwords(str_replace('_', ' ', $task->status))) }}
                    </p>
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ __('No tasks have been added yet.') }}</p>
            @endforelse
        </x-card>
    </div>

    <x-card>
        <h2 class="mb-4 text-lg font-semibold">{{ __('Project Documents') }}</h2>

        @forelse ($project->documents as $document)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b py-3 last:border-0">
                <div>
                    <p class="font-medium">{{ $document->title }}</p>
                    <p class="text-sm text-gray-500">
                        {{ __('Version') }} {{ $document->version }}
                        · {{ $document->uploader?->name ?? '-' }}
                        · {{ $document->created_at?->format('Y-m-d') }}
                    </p>
                </div>

                <a href="{{ route('documents.download', $document) }}"
                   class="text-blue-600 hover:underline">
                    {{ __('Download') }}
                </a>
            </div>
        @empty
            <p class="text-sm text-gray-500">{{ __('No documents have been uploaded yet.') }}</p>
        @endforelse
    </x-card>
@endsection
