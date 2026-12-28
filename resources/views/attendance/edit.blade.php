@extends('layouts.app')

@section('title', __('Correct Attendance'))

@section('content')

<x-page-header :title="__('Correct Attendance')">

    <x-button
        variant="secondary"
        :href="route('attendance.index')">

        {{ __('Back') }}

    </x-button>

</x-page-header>

@error('attendance')

    <div role="alert"
         class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">

        {{ $message }}

    </div>

@enderror

<x-card>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">

        <div class="rounded-lg bg-slate-50 p-4">

            <p class="text-sm text-slate-500">
                {{ __('Employee') }}
            </p>

            <p class="mt-1 font-semibold">
                {{ $attendance->employee?->user?->name ?? __('N/A') }}
            </p>

        </div>

        <div class="rounded-lg bg-slate-50 p-4">

            <p class="text-sm text-slate-500">
                {{ __('Date') }}
            </p>

            <p class="mt-1 font-semibold">
                {{ $attendance->date->format('Y-m-d') }}
            </p>

        </div>

        <div class="rounded-lg bg-slate-50 p-4">

            <p class="text-sm text-slate-500">
                {{ __('Check In') }}
            </p>

            <p class="mt-1 font-semibold">
                {{ $attendance->check_in }}
            </p>

        </div>

    </div>

    <form method="POST"
          action="{{ route('attendance.correct', $attendance) }}"
          class="space-y-5">

        @csrf
        @method('PATCH')

        <x-input
            name="check_out"
            type="time"
            :label="__('Correct Check Out')"
            :help="__('Enter the actual departure time for this attendance date.')"
            step="60"
            required
        />

        <div class="flex flex-wrap gap-3">

            <x-button>
                {{ __('Save Changes') }}
            </x-button>

            <x-button
                variant="secondary"
                :href="route('attendance.index')">

                {{ __('Cancel') }}

            </x-button>

        </div>

    </form>

</x-card>

@endsection