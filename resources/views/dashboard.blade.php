@extends('layouts.app')

@section('title', __('Dashboard') . ' - ' . __('Municipality Management System'))

@section('content')
@use('App\Notifications\EventPublished')
@use('App\Notifications\StatusChanged')
<div class="space-y-6">
    <div class="bg-white border border-slate-200 rounded-lg p-6 shadow-sm">
        <h1 class="text-2xl font-bold text-slate-900 mb-2">
            {{ __('Welcome') }}, {{ $user->name }}
        </h1>
        <div class="flex flex-wrap gap-4 text-sm text-slate-600">
            <span>
                <strong class="text-slate-800">{{ __('Role') }}:</strong>
                {{ $user->role?->label() ?? __('N/A') }}
            </span>
            @if ($user->department)
                <span>
                    <strong class="text-slate-800">{{ __('Department') }}:</strong>
                    {{ $user->department->label() }}
                </span>
            @endif
        </div>
    </div>

    {{-- Cards come from app/Dashboard/Cards. To add one, see app/Dashboard/DashboardCard.php. --}}
    @if ($cards)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ($cards as $card)
                <x-dashboard-card :title="$card->title()" :count="$card->count($user)" :href="$card->url()" />
            @endforeach
        </div>
    @else
        <x-empty-state :message="__('There are no numbers to show here yet.')" />
    @endif

    <x-card>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h2 class="text-lg font-semibold text-slate-900">
                {{ __('Latest notifications') }}
                @if ($unreadCount > 0)
                    <span class="ms-2 text-sm font-medium text-brand-700">{{ __('Unread: :count', ['count' => $unreadCount]) }}</span>
                @endif
            </h2>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <x-button variant="secondary" size="sm">{{ __('Mark all as read') }}</x-button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <x-empty-state :message="__('No notifications yet.')" />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($notifications as $notification)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div class="text-start">
                            <p class="{{ $notification->unread() ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                @if ($notification->type === EventPublished::class)
                                    <a href="{{ route('events.show', $notification->data['subject_id']) }}" class="hover:text-brand-700 hover:underline">
                                        {{ EventPublished::textFor($notification->data) }}
                                    </a>
                                @else
                                    {{ StatusChanged::textFor($notification->data) }}
                                @endif
                            </p>
                            @if ($notification->data['note'] ?? null)
                                <p class="mt-1 text-slate-600" dir="auto">{{ $notification->data['note'] }}</p>
                            @endif
                            <p class="mt-1 text-xs text-slate-500">{{ $notification->created_at->format('Y-m-d H:i') }}</p>
                        </div>

                        @if ($notification->unread())
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                @method('PATCH')
                                <x-button variant="secondary" size="sm">{{ __('Mark as read') }}</x-button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>
@endsection
