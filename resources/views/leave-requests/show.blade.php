@extends('layouts.app')

@section('title', __('Leave Request Details') . ' - ' . __('Municipality Management System'))

@section('content')
    <x-page-header :title="__('Leave Request Details')">
        <x-button
            variant="secondary"
            :href="route('leave-requests.index')"
        >
            {{ __('Back') }}
        </x-button>
    </x-page-header>

    <div class="space-y-6">
        <x-card>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm text-slate-500">
                        {{ __('Employee') }}
                    </p>

                    <p class="font-medium text-slate-900">
                        {{ $leaveRequest->employee?->user?->name ?? __('N/A') }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        {{ __('Department') }}
                    </p>

                    <p class="font-medium text-slate-900">
                        {{ $leaveRequest->employee?->department?->label() ?? __('N/A') }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        {{ __('Leave Type') }}
                    </p>

                    <p class="font-medium text-slate-900">
                        {{ __(Str::headline($leaveRequest->type)) }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        {{ __('Status') }}
                    </p>

                    <x-status-badge :status="$leaveRequest->status" />
                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        {{ __('Start Date') }}
                    </p>

                    <p class="font-medium text-slate-900">
                        {{ $leaveRequest->start_date->format('Y-m-d') }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        {{ __('End Date') }}
                    </p>

                    <p class="font-medium text-slate-900">
                        {{ $leaveRequest->end_date->format('Y-m-d') }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        {{ __('Days') }}
                    </p>

                    <p class="font-medium text-slate-900">
                        {{ $leaveRequest->days }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">
                        {{ __('Submitted At') }}
                    </p>

                    <p class="font-medium text-slate-900">
                        {{ $leaveRequest->created_at?->format('Y-m-d H:i') }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <p class="text-sm text-slate-500">
                        {{ __('Reason') }}
                    </p>

                    <p class="text-slate-900 whitespace-pre-wrap break-words">{{ $leaveRequest->reason ?? __('N/A') }}</p>
                </div>

                @if ($leaveRequest->reviewed_at)
                    <div>
                        <p class="text-sm text-slate-500">
                            {{ __('Reviewed By') }}
                        </p>

                        <p class="font-medium text-slate-900">
                            {{ $leaveRequest->reviewer?->name ?? __('N/A') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">
                            {{ __('Reviewed At') }}
                        </p>

                        <p class="font-medium text-slate-900">
                            {{ $leaveRequest->reviewed_at->format('Y-m-d H:i') }}
                        </p>
                    </div>
                @endif
            </div>
        </x-card>

        @if ($canReview)
            <x-card :title="__('Review Leave Request')">
                <form
                    method="POST"
                    action="{{ route('leave-requests.approve', $leaveRequest) }}"
                    class="space-y-4"
                >
                    @csrf
                    @method('PATCH')

                    <x-textarea
                        name="note"
                        :label="__('Review Note')"
                        rows="3"
                        maxlength="2000"
                    />

                    <div class="flex flex-wrap items-center gap-3">
                        <x-button>
                            {{ __('Approve') }}
                        </x-button>

                        <x-button
                            variant="danger"
                            :formaction="route('leave-requests.reject', $leaveRequest)"
                        >
                            {{ __('Reject') }}
                        </x-button>
                    </div>
                </form>
            </x-card>
        @endif

        @if ($canCancel)
            <x-card :title="__('Cancel Leave Request')">
                <p class="text-sm text-slate-600 mb-4">
                    {{ __('You can cancel this leave request while it is pending.') }}
                </p>

                @if (auth()->user()->hasRole([
                    \App\Models\Role::HR_MANAGER,
                    \App\Models\Role::ADMIN,
                ]))
                    <p class="text-sm text-slate-600 mb-4">
                        {{ __('Your leave request must be reviewed by another authorized reviewer.') }}
                    </p>
                @endif

                <form
                    method="POST"
                    action="{{ route('leave-requests.cancel', $leaveRequest) }}"
                >
                    @csrf
                    @method('PATCH')

                    <x-button variant="danger">
                        {{ __('Cancel Leave Request') }}
                    </x-button>
                </form>
            </x-card>
        @endif

        <x-card :title="__('Status History')">
            <x-status-history :record="$leaveRequest" />
        </x-card>
    </div>
@endsection