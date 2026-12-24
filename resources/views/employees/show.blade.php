@extends('layouts.app')

@section('title', __('Employee Details'))

@section('content')

<x-page-header :title="__('Employee Details')">

    <x-button
        variant="secondary"
        :href="route('employees.index')">
        {{ __('Back') }}
    </x-button>

    <x-button :href="route('employees.edit', $employee)">
        {{ __('Edit') }}
    </x-button>

</x-page-header>

<x-card>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <div>
            <p class="text-sm text-slate-500">{{ __('Name') }}</p>
            <p class="font-semibold text-slate-900">
                {{ $employee->user->name }}
            </p>
        </div>

        <div>
            <p class="text-sm text-slate-500">{{ __('Email') }}</p>
            <p class="font-semibold text-slate-900">
                {{ $employee->user->email }}
            </p>
        </div>

        <div>
            <p class="text-sm text-slate-500">{{ __('Position') }}</p>
            <p class="font-semibold text-slate-900">
                {{ $employee->position }}
            </p>
        </div>

        <div>
            <p class="text-sm text-slate-500">{{ __('Department') }}</p>
            <p class="font-semibold text-slate-900">
                {{ $employee->department->label() }}
            </p>
        </div>

        <div>
            <p class="text-sm text-slate-500">{{ __('Hire Date') }}</p>
            <p class="font-semibold text-slate-900">
                {{ $employee->hire_date->format('Y-m-d') }}
            </p>
        </div>

        @can('viewSalary', $employee)

            <div>
                <p class="text-sm text-slate-500">{{ __('Salary') }}</p>
                <p class="font-semibold text-slate-900">
                    {{ $employee->salary }}
                </p>
            </div>

        @endcan

    </div>

</x-card>

@endsection