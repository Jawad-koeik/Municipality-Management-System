@extends('layouts.app')

@section('title', __('Request Leave') . ' - ' . __('Municipality Management System'))

@section('content')
    <x-page-header :title="__('Request Leave')">
        <x-button
            variant="secondary"
            :href="route('leave-requests.index')"
        >
            {{ __('Back') }}
        </x-button>
    </x-page-header>

    <x-card>
        <form
            method="POST"
            action="{{ route('leave-requests.store') }}"
            class="space-y-6"
        >
            @csrf

            <x-select
                name="type"
                :label="__('Leave Type')"
                :options="[
                    'annual' => __('Annual'),
                    'sick' => __('Sick'),
                    'unpaid' => __('Unpaid'),
                    'other' => __('Other'),
                ]"
                :placeholder="__('Choose a leave type')"
                required
            />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input
                    name="start_date"
                    type="date"
                    :label="__('Start Date')"
                    required
                />

                <x-input
                    name="end_date"
                    type="date"
                    :label="__('End Date')"
                    required
                />
            </div>

            <div class="rounded-md bg-slate-50 border border-slate-200 p-4">
                <p class="text-sm text-slate-600">
                    {{ __('The number of leave days is calculated automatically, including the start and end dates.') }}
                </p>
            </div>

            <x-textarea
                name="reason"
                :label="__('Reason')"
                rows="5"
                maxlength="2000"
                required
            />

            <div class="flex flex-wrap items-center gap-3">
                <x-button>
                    {{ __('Submit Request') }}
                </x-button>

                <x-button
                    variant="secondary"
                    :href="route('leave-requests.index')"
                >
                    {{ __('Cancel') }}
                </x-button>
            </div>
        </form>
    </x-card>
@endsection