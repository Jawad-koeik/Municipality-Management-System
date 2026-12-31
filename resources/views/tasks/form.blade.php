@extends('layouts.app')

@section('content')
    <x-page-header :title="$task ? __('Edit Task') : __('Add Task')" :subtitle="$project->name" />

    <x-card>
        <form method="POST" action="{{ $task ? route('projects.tasks.update', [$project, $task]) : route('projects.tasks.store', $project) }}" class="space-y-5">
            @csrf
            @if ($task)
                @method('PUT')
            @endif

            <x-input name="title" :label="__('Task Title')" :value="$task?->title" maxlength="150" required />
            <x-select name="assignee_id" :label="__('Assignee')" :options="$assignees" :value="$task?->assignee_id" :placeholder="__('Select staff member')" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="start_date" type="date" :label="__('Start date')" :value="$task?->start_date?->format('Y-m-d')" />
                <x-input name="end_date" type="date" :label="__('End date')" :value="$task?->end_date?->format('Y-m-d')" />
            </div>

            <div class="flex flex-wrap gap-3">
                <x-button>{{ __('Save Task') }}</x-button>
                <x-button variant="secondary" :href="route('projects.show', $project)">{{ __('Cancel') }}</x-button>
            </div>
        </form>
    </x-card>
@endsection
