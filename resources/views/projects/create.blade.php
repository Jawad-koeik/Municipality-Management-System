@extends('layouts.app')

@section('content')
    <x-page-header
        :title="__('Create Project')"
        :description="__('Add a new municipal project.')"
    />

    <x-card>
        <form method="POST" action="{{ route('projects.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-sm font-medium">
                    {{ __('Project Name') }}
                </label>

                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    maxlength="150"
                    class="w-full rounded-lg border border-gray-300 p-2"
                >

                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="department_id" class="mb-1 block text-sm font-medium">
                    {{ __('Department') }}
                </label>

                <select
                    id="department_id"
                    name="department_id"
                    required
                    class="w-full rounded-lg border border-gray-300 p-2"
                >
                    <option value="">{{ __('Select Department') }}</option>

                    @foreach ($departments as $department)
                        <option
                            value="{{ $department->id }}"
                            @selected(old('department_id') == $department->id)
                        >
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>

                @error('department_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="budget" class="mb-1 block text-sm font-medium">
                    {{ __('Budget') }}
                </label>

                <input
                    id="budget"
                    type="number"
                    name="budget"
                    value="{{ old('budget') }}"
                    min="0"
                    step="0.01"
                    required
                    class="w-full rounded-lg border border-gray-300 p-2"
                >

                @error('budget')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="start_date" class="mb-1 block text-sm font-medium">
                    {{ __('Start Date') }}
                </label>

                <input
                    id="start_date"
                    type="date"
                    name="start_date"
                    value="{{ old('start_date') }}"
                    required
                    class="w-full rounded-lg border border-gray-300 p-2"
                >

                @error('start_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="end_date" class="mb-1 block text-sm font-medium">
                    {{ __('End Date') }}
                </label>

                <input
                    id="end_date"
                    type="date"
                    name="end_date"
                    value="{{ old('end_date') }}"
                    min="{{ old('start_date') }}"
                    class="w-full rounded-lg border border-gray-300 p-2"
                >

                @error('end_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex gap-3">
                <x-button type="submit">
                    {{ __('Save Project') }}
                </x-button>

                <a href="{{ route('projects.index') }}"
                   class="rounded-lg border px-4 py-2">
                    {{ __('Cancel') }}
                </a>
            </div>
        </form>
    </x-card>
@endsection
