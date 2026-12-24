@extends('layouts.app')

@section('content')
    <x-page-header
        :title="__('Projects')"
        :subtitle="__('Manage municipal projects and track their progress.')"
    >
        <x-button :href="route('projects.create')">
            {{ __('Add Project') }}
        </x-button>
    </x-page-header>

    <x-card>
        <form method="GET" action="{{ route('projects.index') }}">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium">
                        {{ __('Status') }}
                    </label>

                    <select
                        id="status"
                        name="status"
                        class="w-full rounded-lg border-gray-300"
                    >
                        <option value="">{{ __('All statuses') }}</option>

                        @foreach (['planned', 'in_progress', 'on_hold', 'completed', 'cancelled'] as $status)
                            <option
                                value="{{ $status }}"
                                @selected(request('status') === $status)
                            >
                                {{ __(ucwords(str_replace('_', ' ', $status))) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="department_id" class="mb-1 block text-sm font-medium">
                        {{ __('Department') }}
                    </label>

                    <select
                        id="department_id"
                        name="department_id"
                        class="w-full rounded-lg border-gray-300"
                    >
                        <option value="">{{ __('All departments') }}</option>

                        @foreach ($departments as $department)
                            <option
                                value="{{ $department->id }}"
                                @selected((string) request('department_id') === (string) $department->id)
                            >
                                {{ $department->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <x-button type="submit">
                        {{ __('Filter') }}
                    </x-button>

                    <a
                        href="{{ route('projects.index') }}"
                        class="rounded-lg border px-4 py-2 text-sm"
                    >
                        {{ __('Reset') }}
                    </a>
                </div>
            </div>
        </form>
    </x-card>

    <x-card>
        @if ($projects->isEmpty())
            <x-empty-state
                :message="__('There are no projects matching your filters.')"
            />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="p-3">{{ __('Project') }}</th>
                            <th class="p-3">{{ __('Department') }}</th>
                            <th class="p-3">{{ __('Status') }}</th>
                            <th class="p-3">{{ __('Budget') }}</th>
                            <th class="p-3">{{ __('Start date') }}</th>
                            <th class="p-3">{{ __('End date') }}</th>
                            <th class="p-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($projects as $project)
                            <tr class="border-b">
                                <td class="p-3 font-medium">
                                    {{ $project->name }}
                                </td>

                                <td class="p-3">
                                    {{ $project->department?->label() ?? '—' }}
                                </td>

                                <td class="p-3">
                                    <x-status-badge :status="$project->status" />
                                </td>

                                <td class="p-3">
                                    {{ number_format((float) $project->budget, 2) }}
                                </td>

                                <td class="p-3">
                                    {{ $project->start_date?->format('Y-m-d') ?? '—' }}
                                </td>

                                <td class="p-3">
                                    {{ $project->end_date?->format('Y-m-d') ?? '—' }}
                                </td>

                                <td class="p-3">
                                    <div class="flex flex-wrap gap-2">
                                        <a
                                            href="{{ route('projects.show', $project) }}"
                                            class="text-blue-600 hover:underline"
                                        >
                                            {{ __('View') }}
                                        </a>

                                        <a
                                            href="{{ route('projects.edit', $project) }}"
                                            class="text-blue-600 hover:underline"
                                        >
                                            {{ __('Edit') }}
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('projects.destroy', $project) }}"
                                            onsubmit="return confirm('{{ __('Are you sure you want to delete this project?') }}')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="text-red-600 hover:underline"
                                            >
                                                {{ __('Delete') }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $projects->links() }}
            </div>
        @endif
    </x-card>
@endsection
