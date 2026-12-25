@extends('layouts.app')

@section('title', __('Staff Accounts'))

@section('content')

@php
    $roleOptions = $roles->mapWithKeys(fn ($role) => [$role->id => $role->label()])->all();
    $statusOptions = collect(\App\Http\Requests\StaffRequest::STATUSES)
        ->mapWithKeys(fn ($status) => [$status => __(Str::headline($status))])->all();
@endphp

<div class="space-y-6">

    <x-page-header :title="__('Staff Accounts')">
        <x-button :href="route('staff.create')">
            {{ __('Add Staff Account') }}
        </x-button>
    </x-page-header>

    <x-card>

        <form method="GET"
              action="{{ route('staff.index') }}"
              class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 items-end">

            <x-input
                name="search"
                :label="__('Search by name or email')"
                :value="request('search')"
                maxlength="100"
            />

            <x-select
                name="role_id"
                :label="__('Role')"
                :options="$roleOptions"
                :value="request('role_id')"
                :placeholder="__('All roles')"
            />

            <x-select
                name="status"
                :label="__('Status')"
                :options="$statusOptions"
                :value="request('status')"
                :placeholder="__('All statuses')"
            />

            <div class="flex flex-wrap gap-2">
                <x-button>{{ __('Search') }}</x-button>

                <x-button variant="secondary" :href="route('staff.index')">
                    {{ __('Reset') }}
                </x-button>
            </div>

        </form>

        <div class="overflow-x-auto">

            <table class="w-full text-sm text-start">

                <thead class="bg-slate-100 text-slate-700">
                    <tr>
                        <th class="p-3 text-start">{{ __('Name') }}</th>
                        <th class="p-3 text-start">{{ __('Email') }}</th>
                        <th class="p-3 text-start">{{ __('Role') }}</th>
                        <th class="p-3 text-start">{{ __('Department') }}</th>
                        <th class="p-3 text-start">{{ __('Status') }}</th>
                        <th class="p-3 text-start">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-200">

                    @forelse ($staff as $user)
                        <tr class="hover:bg-slate-50">
                            <td class="p-3">{{ $user->name }}</td>
                            <td class="p-3">{{ $user->email }}</td>
                            <td class="p-3">{{ $user->role->label() }}</td>
                            <td class="p-3">{{ $user->department?->label() ?? '—' }}</td>
                            <td class="p-3"><x-status-badge :status="$user->status" /></td>
                            <td class="p-3">
                                <x-button variant="secondary" size="sm" :href="route('staff.edit', $user)">
                                    {{ __('Edit') }}
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-slate-500">
                                {{ __('No staff accounts found.') }}
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-4">
            {{ $staff->links() }}
        </div>

    </x-card>

</div>

@endsection
