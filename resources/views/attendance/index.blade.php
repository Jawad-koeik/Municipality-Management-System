@extends('layouts.app')

@section('title', __('Attendance'))

@section('content')

<div class="space-y-6">

    <x-page-header :title="__('Attendance')" />

    @error('attendance')
        <div role="alert"
             class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ $message }}
        </div>
    @enderror

    <x-card :title="__('Attendance Today')">

        <p class="mb-4 text-sm text-slate-500">
            {{ $today }}
        </p>

        @if ($ownEmployee)

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">
                        {{ __('Check In') }}
                    </p>

                    <p class="mt-1 text-xl font-semibold">
                        {{ $todayAttendance?->check_in ?? __('Not recorded') }}
                    </p>
                </div>

                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">
                        {{ __('Check Out') }}
                    </p>

                    <p class="mt-1 text-xl font-semibold">
                        {{ $todayAttendance?->check_out ?? __('Not recorded') }}
                    </p>
                </div>

                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">
                        {{ __('Hours Worked') }}
                    </p>

                    <p class="mt-1 text-xl font-semibold">
                        {{ $todayAttendance?->hours_worked ?? '—' }}
                    </p>
                </div>

            </div>

            <div class="mt-5 flex flex-wrap gap-3">

                @if (! $todayAttendance)

                    <form method="POST"
                          action="{{ route('attendance.check-in') }}">

                        @csrf

                        <x-button>
                            {{ __('Check In') }}
                        </x-button>

                    </form>

                @elseif ($todayAttendance->check_in && ! $todayAttendance->check_out)

                    <form method="POST"
                          action="{{ route('attendance.check-out') }}">

                        @csrf

                        <x-button>
                            {{ __('Check Out') }}
                        </x-button>

                    </form>

                @elseif ($todayAttendance->check_out)

                    <p class="text-sm font-medium text-green-700">
                        {{ __('Attendance completed for today.') }}
                    </p>

                @endif

            </div>

        @else

            <p class="text-sm text-amber-700">
                {{ __('You do not have an employee record.') }}
            </p>

        @endif

    </x-card>

    <x-card :title="$canViewAll ? __('All Attendance') : __('My Attendance')">

        @php
            $employeeOptions = $employees->mapWithKeys(fn ($employee) => [
                $employee->id => $employee->user->name
            ])->all();
        @endphp

        <form method="GET"
              action="{{ route('attendance.index') }}"
              class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 items-end">

            @if ($canViewAll)

                <x-select
                    name="employee_id"
                    :label="__('Employee')"
                    :options="$employeeOptions"
                    :value="request('employee_id')"
                    :placeholder="__('All Employees')"
                />

            @endif

            <x-input
                name="date"
                type="date"
                :label="__('Date')"
                :value="request('date')"
            />

            <div class="flex flex-wrap gap-2">

                <x-button>
                    {{ __('Search') }}
                </x-button>

                <x-button
                    variant="secondary"
                    :href="route('attendance.index')">

                    {{ __('Reset') }}

                </x-button>

            </div>

        </form>

        <div class="overflow-x-auto">

            <table class="w-full text-sm text-start">

                <thead class="bg-slate-100 text-slate-700">

                    <tr>
                        <th class="p-3 text-start">{{ __('Employee') }}</th>
                        <th class="p-3 text-start">{{ __('Department') }}</th>
                        <th class="p-3 text-start">{{ __('Date') }}</th>
                        <th class="p-3 text-start">{{ __('Check In') }}</th>
                        <th class="p-3 text-start">{{ __('Check Out') }}</th>
                        <th class="p-3 text-start">{{ __('Hours Worked') }}</th>

                        @if ($canViewAll)
                            <th class="p-3 text-start">
                                {{ __('Actions') }}
                            </th>
                        @endif

                    </tr>

                </thead>

                <tbody class="divide-y divide-slate-200">

                    @forelse ($attendanceRecords as $attendance)

                        <tr class="hover:bg-slate-50">

                            <td class="p-3">
                                {{ $attendance->employee?->user?->name ?? __('N/A') }}
                            </td>

                            <td class="p-3">
                                {{ $attendance->employee?->department?->label() ?? __('N/A') }}
                            </td>

                            <td class="p-3">
                                {{ $attendance->date->format('Y-m-d') }}
                            </td>

                            <td class="p-3">
                                {{ $attendance->check_in ?? '—' }}
                            </td>

                            <td class="p-3">
                                {{ $attendance->check_out ?? '—' }}
                            </td>

                            <td class="p-3">
                                {{ $attendance->hours_worked ?? '—' }}
                            </td>

                            @if ($canViewAll)

                                <td class="p-3">

                                    @if ($attendance->check_in && ! $attendance->check_out)

                                        @can('update', $attendance)

                                            <x-button
                                                variant="secondary"
                                                size="sm"
                                                :href="route('attendance.edit', $attendance)">

                                                {{ __('Correct Check Out') }}

                                            </x-button>

                                        @endcan

                                    @else

                                        —

                                    @endif

                                </td>

                            @endif

                        </tr>

                    @empty

                        <tr>
                            <td colspan="{{ $canViewAll ? 7 : 6 }}"
                                class="p-6 text-center text-slate-500">

                                {{ __('No attendance records found.') }}

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-4">
            {{ $attendanceRecords->links() }}
        </div>

    </x-card>

</div>

@endsection