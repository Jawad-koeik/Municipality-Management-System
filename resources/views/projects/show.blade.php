@extends('layouts.app')

@section('content')
    <x-page-header
        :title="$project->name"
        :subtitle="__('Project Details')"
    >
        <a href="{{ route('projects.edit', $project) }}"
           class="inline-flex items-center rounded-lg bg-brand-700 px-5 py-3 font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            {{ __('Edit Project') }}
        </a>
    </x-page-header>

    <div class="grid gap-6 md:grid-cols-2">
        <x-card>
            <h2 class="mb-4 text-lg font-semibold">{{ __('Project Information') }}</h2>

            <dl class="space-y-3">
                <div>
                    <dt class="text-sm text-gray-500">{{ __('Department') }}</dt>
                    <dd class="font-medium">{{ $project->department?->label() ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">{{ __('Budget') }}</dt>
                    <dd class="font-medium">{{ number_format((float) $project->budget, 2) }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">{{ __('Start date') }}</dt>
                    <dd class="font-medium">{{ $project->start_date?->format('Y-m-d') }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">{{ __('End date') }}</dt>
                    <dd class="font-medium">{{ $project->end_date?->format('Y-m-d') ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">{{ __('Status') }}</dt>
                    <dd><x-status-badge :status="$project->status" /></dd>
                </div>
            </dl>
        </x-card>

        <x-card>
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">{{ __('Project Tasks') }}</h2>
                <x-button size="sm" :href="route('projects.tasks.create', $project)">{{ __('Add Task') }}</x-button>
            </div>

            <div class="mb-3">
                <p id="project-progress" class="mb-2 text-sm font-medium">{{ __(':done of :total tasks done', ['done' => $doneTasks, 'total' => $totalTasks]) }}</p>
                <progress aria-labelledby="project-progress" value="{{ $doneTasks }}" max="{{ max(1, $totalTasks) }}" class="h-2 w-full accent-brand-700"></progress>
            </div>

            @forelse ($project->tasks as $task)
                <div class="border-b border-slate-200 py-3 last:border-0">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <p class="font-medium break-words">{{ $task->title }}</p>
                        <x-status-badge :status="$task->status" />
                    </div>
                    <p class="text-sm text-gray-500">
                        {{ __('Assignee') }}: {{ $task->assignee?->name ?? '-' }}
                    </p>
                    <p class="text-sm text-gray-500">
                        {{ __('Start date') }}: {{ $task->start_date?->format('Y-m-d') ?? '-' }}
                        · {{ __('End date') }}: {{ $task->end_date?->format('Y-m-d') ?? '-' }}
                    </p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-button size="sm" variant="secondary" :href="route('projects.tasks.edit', [$project, $task])">{{ __('Edit') }}</x-button>
                        <form method="POST" action="{{ route('projects.tasks.destroy', [$project, $task]) }}"
                              onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('Are you sure you want to delete this task?') }}">
                            @csrf
                            @method('DELETE')
                            <x-button size="sm" variant="danger">{{ __('Delete') }}</x-button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ __('No tasks have been added yet.') }}</p>
            @endforelse
        </x-card>
    </div>

    @php
        $allowedStatuses = $project::STATUS_TRANSITIONS[$project->status] ?? [];
    @endphp

    <x-card>
        <h2 class="mb-4 text-lg font-semibold">{{ __('Change Project Status') }}</h2>

        @if (count($allowedStatuses) > 0)
            <form method="POST" action="{{ route('projects.status', $project) }}" class="space-y-4">
                @csrf

                <div>
                    <label for="status" class="mb-1 block text-sm font-medium">
                        {{ __('Next Status') }}
                    </label>

                    <select
                        id="status"
                        name="status"
                        required
                        class="w-full rounded-lg border-gray-300"
                    >
                        <option value="">{{ __('Select status') }}</option>

                        @foreach ($allowedStatuses as $status)
                            <option value="{{ $status }}" @selected(old('status') === $status)>
                                {{ __(ucwords(str_replace('_', ' ', $status))) }}
                            </option>
                        @endforeach
                    </select>

                    @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="note" class="mb-1 block text-sm font-medium">
                        {{ __('Note') }}
                    </label>

                    <textarea
                        id="note"
                        name="note"
                        maxlength="1000"
                        rows="3"
                        class="w-full rounded-lg border-gray-300"
                        placeholder="{{ __('A note is required when putting a project on hold or cancelling it.') }}"
                    >{{ old('note') }}</textarea>

                    <p class="mt-1 text-sm text-gray-500">
                        {{ __('Required when the next status is On Hold or Cancelled.') }}
                    </p>

                    @error('note')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center rounded-lg bg-brand-700 px-5 py-3 font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
                >
                    {{ __('Update Status') }}
                </button>
            </form>
        @else
            <p class="text-sm text-gray-500">
                {{ __('This project has reached a final status and cannot be changed.') }}
            </p>
        @endif
    </x-card>

    <x-card>
        <h2 class="mb-4 text-lg font-semibold">{{ __('Status History') }}</h2>
        <x-status-history :record="$project" />
    </x-card>

    <x-card>
        <h2 class="mb-4 text-lg font-semibold">{{ __('Project Documents') }}</h2>

        @can('update', $project)
            <form method="POST" action="{{ route('projects.documents.store', $project) }}" enctype="multipart/form-data"
                  class="mb-4 space-y-4 rounded-lg border border-slate-200 p-4">
                @csrf
                <x-input name="title" :label="__('Document Title')" maxlength="150" required
                         :help="__('Use the same title to upload a new version.')" />
                <x-input name="document" type="file" :label="__('Document')" accept=".pdf,.jpg,.jpeg,.png" required
                         :help="__('PDF, JPG or PNG (max 5 MB).')" />
                <x-button>{{ __('Upload Document') }}</x-button>
            </form>
        @endcan

        @forelse ($project->documents as $document)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b py-3 last:border-0">
                <div>
                    <p class="font-medium">{{ $document->title }}</p>
                    <p class="text-sm text-gray-500">
                        {{ __('Version') }} {{ $document->version }}
                        · {{ __('Uploaded by') }}: {{ $document->uploader?->name ?? '-' }}
                        · {{ __('Uploaded at') }}: {{ $document->created_at?->format('Y-m-d H:i') ?? '-' }}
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
