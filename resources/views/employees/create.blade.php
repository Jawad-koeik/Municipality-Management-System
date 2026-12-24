@extends('layouts.app')

@section('title', __('Add Employee'))

@section('content')

@php
    $userOptions = $users->mapWithKeys(fn ($user) => [
        $user->id => $user->name . ' (' . $user->email . ')'
    ])->all();

    $departmentOptions = $departments->mapWithKeys(fn ($department) => [
        $department->id => $department->label()
    ])->all();
@endphp

<x-page-header :title="__('Add Employee')">
    <x-button
        variant="secondary"
        :href="route('employees.index')">
        {{ __('Back') }}
    </x-button>
</x-page-header>

<x-card>

    @if ($users->isEmpty())
        <p class="mb-4 text-sm text-amber-700">
            {{ __('No available staff accounts.') }}
        </p>
    @endif

    <form method="POST"
          action="{{ route('employees.store') }}"
          class="space-y-5">

        @csrf

        <x-select
            name="user_id"
            :label="__('Staff Account')"
            :options="$userOptions"
            :placeholder="__('Choose an account')"
            required
        />

        <x-input
            name="position"
            :label="__('Position')"
            maxlength="100"
            required
        />

        <x-select
            name="department_id"
            :label="__('Department')"
            :options="$departmentOptions"
            :placeholder="__('Choose a department')"
            required
        />

        <x-input
            name="hire_date"
            type="date"
            :label="__('Hire Date')"
            required
        />

        <x-input
            name="salary"
            type="number"
            :label="__('Salary')"
            min="0"
            max="9999999999.99"
            step="0.01"
            required
        />

        <div class="flex flex-wrap gap-3">

            <x-button :disabled="$users->isEmpty()">
                {{ __('Save') }}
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