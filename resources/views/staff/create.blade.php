@extends('layouts.app')

@section('title', __('Add Staff Account'))

@section('content')

@php
    $roleOptions = $roles->mapWithKeys(fn ($role) => [$role->id => $role->label()])->all();
    $departmentOptions = $departments->mapWithKeys(fn ($department) => [$department->id => $department->label()])->all();
@endphp

<x-page-header :title="__('Add Staff Account')">
    <x-button variant="secondary" :href="route('staff.index')">
        {{ __('Back') }}
    </x-button>
</x-page-header>

<x-card>

    <form method="POST" action="{{ route('staff.store') }}" class="space-y-5">

        @csrf

        <x-input name="name" :label="__('Name')" maxlength="255" required />

        <x-input name="email" type="email" :label="__('Email')" maxlength="255" autocomplete="off" required />

        <x-select
            name="role_id"
            :label="__('Role')"
            :options="$roleOptions"
            :placeholder="__('Choose a role')"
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
            name="password"
            type="password"
            :label="__('First password')"
            :help="__('At least 8 characters. Give it to the staff member in person.')"
            minlength="8"
            autocomplete="new-password"
            required
        />

        <x-input
            name="password_confirmation"
            type="password"
            :label="__('Confirm Password')"
            minlength="8"
            autocomplete="new-password"
            required
        />

        <div class="flex flex-wrap gap-3">
            <x-button>{{ __('Save') }}</x-button>

            <x-button variant="secondary" :href="route('staff.index')">
                {{ __('Cancel') }}
            </x-button>
        </div>

    </form>

</x-card>

@endsection
