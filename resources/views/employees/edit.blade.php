@extends('layouts.app')

@section('title', __('Edit Employee'))

@section('content')

@php
    $departmentOptions = $departments->mapWithKeys(fn ($department) => [
        $department->id => $department->label()
    ])->all();
@endphp

<x-page-header :title="__('Edit Employee')">

    <x-button
        variant="secondary"
        :href="route('employees.index')">
        {{ __('Back') }}
    </x-button>

</x-page-header>

<x-card>

    <form method="POST"
          action="{{ route('employees.update', $employee) }}"
          class="space-y-5">

        @csrf
        @method('PUT')

        <div>
            <p class="text-sm font-medium text-slate-700">
                {{ __('Staff Account') }}
            </p>

            <p class="mt-1 text-slate-900 font-semibold">
                {{ $employee->user->name }}
                ({{ $employee->user->email }})
            </p>
        </div>

        <x-input
            name="position"
            :label="__('Position')"
            :value="$employee->position"
            maxlength="100"
            required
        />

        <x-select
            name="department_id"
            :label="__('Department')"
            :options="$departmentOptions"
            :value="$employee->department_id"
            :placeholder="__('Choose a department')"
            required
        />

        <x-input
            name="hire_date"
            type="date"
            :label="__('Hire Date')"
            :value="$employee->hire_date->format('Y-m-d')"
            required
        />

        <x-input
            name="salary"
            type="number"
            :label="__('Salary')"
            :value="$employee->salary"
            min="0"
            max="9999999999.99"
            step="0.01"
            required
        />

        <div class="flex flex-wrap gap-3">

            <x-button>
                {{ __('Save Changes') }}
            </x-button>

            <x-button
                variant="secondary"
                :href="route('employees.index')">
                {{ __('Cancel') }}
            </x-button>

        </div>

    </form>

</x-card>

@endsection