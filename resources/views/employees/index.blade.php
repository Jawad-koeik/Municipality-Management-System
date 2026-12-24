@extends('layouts.app')

@section('title', __('Employees'))

@section('content')

<div class="space-y-6">

    <x-page-header :title="__('Employees')">
        <x-button :href="route('employees.create')">
            {{ __('Add Employee') }}
        </x-button>
    </x-page-header>

    <x-card>

        @php
            $departmentOptions = $departments->mapWithKeys(fn ($department) => [
                $department->id => $department->label()
            ])->all();
        @endphp

        <form method="GET"
              action="{{ route('employees.index') }}"
              class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 items-end">

            <x-input
                name="search"
                :label="__('Search by name')"
                :value="request('search')"
                maxlength="100"
            />

            <x-select
                name="department_id"
                :label="__('Department')"
                :options="$departmentOptions"
                :value="request('department_id')"
                :placeholder="__('All Departments')"
            />

            <div class="flex flex-wrap gap-2">

                <x-button>
                    {{ __('Search') }}
                </x-button>

                <x-button
                    variant="secondary"
                    :href="route('employees.index')">
                    {{ __('Reset') }}
                </x-button>

            </div>

        </form>

        <div class="overflow-x-auto">

            <table class="w-full text-sm text-start">

                <thead class="bg-slate-100 text-slate-700">
                    <tr>
                        <th class="p-3 text-start">{{ __('Name') }}</th>
                        <th class="p-3 text-start">{{ __('Position') }}</th>
                        <th class="p-3 text-start">{{ __('Department') }}</th>
                        <th class="p-3 text-start">{{ __('Hire Date') }}</th>
                        <th class="p-3 text-start">{{ __('Salary') }}</th>
                        <th class="p-3 text-start">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-200">

                    @forelse ($employees as $employee)

                        <tr class="hover:bg-slate-50">

                            <td class="p-3">
                                {{ $employee->user->name }}
                            </td>

                            <td class="p-3">
                                {{ $employee->position }}
                            </td>

                            <td class="p-3">
                                {{ $employee->department->label() }}
                            </td>

                            <td class="p-3">
                                {{ $employee->hire_date->format('Y-m-d') }}
                            </td>

                            <td class="p-3">
                                @can('viewSalary', $employee)
                                    {{ $employee->salary }}
                                @endcan
                            </td>

                            <td class="p-3">

                                <div class="flex flex-wrap gap-2">

                                    <x-button
                                        variant="secondary"
                                        size="sm"
                                        :href="route('employees.show', $employee)">
                                        {{ __('View') }}
                                    </x-button>

                                    <x-button
                                        variant="secondary"
                                        size="sm"
                                        :href="route('employees.edit', $employee)">
                                        {{ __('Edit') }}
                                    </x-button>

                                    <form
                                        method="POST"
                                        action="{{ route('employees.destroy', $employee) }}"
                                        data-confirm="{{ __('Are you sure you want to delete this employee?') }}"
                                        onsubmit="return confirm(this.dataset.confirm)">

                                        @csrf
                                        @method('DELETE')

                                        <x-button variant="danger" size="sm">
                                            {{ __('Delete') }}
                                        </x-button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="p-6 text-center text-slate-500">
                                {{ __('No employees found.') }}
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-4">
            {{ $employees->links() }}
        </div>

    </x-card>

</div>

@endsection