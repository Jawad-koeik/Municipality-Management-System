@extends('layouts.app')

@section('title', __('Leave Requests') . ' - ' . __('Municipality Management System'))

@section('content')
    <x-page-header :title="$canViewAll ? __('All Leave Requests') : __('My Leave Requests')">
        @if ($canCreate)
            <x-button :href="route('leave-requests.create')">
                {{ __('Request Leave') }}
            </x-button>
        @endif
    </x-page-header>

    <x-card>
        @if ($leaveRequests->isEmpty())
            <x-empty-state :message="__('No leave requests found.')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-slate-100 text-slate-700">
                        <tr>
                            @if ($canViewAll)
                                <th scope="col" class="px-3 py-3 text-start">
                                    {{ __('Employee') }}
                                </th>

                                <th scope="col" class="px-3 py-3 text-start">
                                    {{ __('Department') }}
                                </th>
                            @endif

                            <th scope="col" class="px-3 py-3 text-start">
                                {{ __('Leave Type') }}
                            </th>

                            <th scope="col" class="px-3 py-3 text-start">
                                {{ __('Start Date') }}
                            </th>

                            <th scope="col" class="px-3 py-3 text-start">
                                {{ __('End Date') }}
                            </th>

                            <th scope="col" class="px-3 py-3 text-start">
                                {{ __('Days') }}
                            </th>

                            <th scope="col" class="px-3 py-3 text-start">
                                {{ __('Status') }}
                            </th>

                            <th scope="col" class="px-3 py-3 text-start">
                                {{ __('Actions') }}
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200">
                        @foreach ($leaveRequests as $leaveRequest)
                            <tr class="hover:bg-slate-50">
                                @if ($canViewAll)
                                    <td class="px-3 py-4 text-slate-900">
                                        {{ $leaveRequest->employee?->user?->name ?? __('N/A') }}
                                    </td>

                                    <td class="px-3 py-4 text-slate-600">
                                        {{ $leaveRequest->employee?->department?->label() ?? __('N/A') }}
                                    </td>
                                @endif

                                <td class="px-3 py-4 text-slate-900">
                                    {{ __(Str::headline($leaveRequest->type)) }}
                                </td>

                                <td class="px-3 py-4 whitespace-nowrap">
                                    {{ $leaveRequest->start_date->format('Y-m-d') }}
                                </td>

                                <td class="px-3 py-4 whitespace-nowrap">
                                    {{ $leaveRequest->end_date->format('Y-m-d') }}
                                </td>

                                <td class="px-3 py-4">
                                    {{ $leaveRequest->days }}
                                </td>

                                <td class="px-3 py-4">
                                    <x-status-badge :status="$leaveRequest->status" />
                                </td>

                                <td class="px-3 py-4">
                                    <x-button
                                        variant="secondary"
                                        size="sm"
                                        :href="route('leave-requests.show', $leaveRequest)"
                                    >
                                        {{ __('View') }}
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($leaveRequests->hasPages())
                <div class="mt-6">
                    {{ $leaveRequests->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection