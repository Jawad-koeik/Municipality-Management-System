@extends('layouts.app')

@section('title', __('Edit Staff Account'))

@section('content')

@php
    $isOwnAccount = $user->is(auth()->user());
    $roleOptions = $roles->mapWithKeys(fn ($role) => [$role->id => $role->label()])->all();
    $departmentOptions = $departments->mapWithKeys(fn ($department) => [$department->id => $department->label()])->all();
    $statusOptions = collect(\App\Http\Requests\StaffRequest::STATUSES)
        ->mapWithKeys(fn ($status) => [$status => __(Str::headline($status))])->all();
@endphp

<x-page-header :title="__('Edit Staff Account')">
    <x-button variant="secondary" :href="route('staff.index')">
        {{ __('Back') }}
    </x-button>
</x-page-header>

<x-card>

    <form method="POST" action="{{ route('staff.update', $user) }}" class="space-y-5">

        @csrf
        @method('PUT')

        <x-input name="name" :label="__('Name')" :value="$user->name" maxlength="255" required />

        <x-input name="email" type="email" :label="__('Email')" :value="$user->email" maxlength="255" autocomplete="off" required />

        <x-select
            name="department_id"
            :label="__('Department')"
            :options="$departmentOptions"
            :value="$user->department_id"
            :placeholder="__('Choose a department')"
            required
        />

        @if ($isOwnAccount)
            <div class="text-sm text-slate-600">
                <p>
                    <strong class="text-slate-800">{{ __('Role') }}:</strong> {{ $user->role->label() }}
                    <x-status-badge :status="$user->status" class="ms-2" />
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ __('You cannot change the role or status of your own account.') }}
                </p>

                @foreach (['role_id', 'status'] as $field)
                    @error($field)
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                @endforeach
            </div>
        @else
            <x-select
                name="role_id"
                :label="__('Role')"
                :options="$roleOptions"
                :value="$user->role_id"
                required
            />

            <x-select
                name="status"
                :label="__('Status')"
                :options="$statusOptions"
                :value="$user->status"
                required
            />
        @endif

        <x-input
            name="password"
            type="password"
            :label="__('New password')"
            :help="__('Leave empty to keep the current password.')"
            minlength="8"
            autocomplete="new-password"
        />

        <x-input
            name="password_confirmation"
            type="password"
            :label="__('Confirm Password')"
            minlength="8"
            autocomplete="new-password"
        />

        <div class="flex flex-wrap gap-3">
            <x-button>{{ __('Save Changes') }}</x-button>

            <x-button variant="secondary" :href="route('staff.index')">
                {{ __('Cancel') }}
            </x-button>
        </div>

    </form>

</x-card>

@endsection
