@extends('layouts.app')

@section('content')
    <x-page-header :title="__('My Tasks')" />

    @error('status')
        <x-alert type="error" class="mb-4">{{ $message }}</x-alert>
    @enderror

    <x-card>
        <div class="divide-y divide-slate-200">
            @forelse ($tasks as $task)
                <div class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0 space-y-1">
                        <h2 class="font-semibold break-words">{{ $task->title }}</h2>
                        <p class="text-sm text-slate-600">{{ __('Project') }}: {{ $task->project->name }}</p>
                        <p class="text-sm text-slate-600">
                            {{ __('Start date') }}: {{ $task->start_date?->format('Y-m-d') ?? '-' }}
                            · {{ __('End date') }}: {{ $task->end_date?->format('Y-m-d') ?? '-' }}
                        </p>
                        <x-status-badge :status="$task->status" />
                    </div>

                    <form method="POST" action="{{ route('my-tasks.status', $task) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="status-{{ $task->id }}" class="mb-1 block text-sm font-medium text-slate-700">{{ __('Status') }}</label>
                            <select id="status-{{ $task->id }}" name="status" required class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach (\App\Models\Task::STATUSES as $status)
                                    <option value="{{ $status }}" @selected($task->status === $status)>{{ __(Str::headline($status)) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <x-button>{{ __('Update Status') }}</x-button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('You have no assigned tasks.') }}</p>
            @endforelse
        </div>
    </x-card>

    {{ $tasks->links() }}
@endsection
