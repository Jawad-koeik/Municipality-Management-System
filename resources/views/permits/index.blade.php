@extends('layouts.app')

@section('title', __('My Permits'))

@section('content')
    @php
        $typeLabels = [
            'business' => __('Business Permit'),
            'construction' => __('Construction Permit'),
            'vehicle' => __('Vehicle Permit'),
            'event' => __('Event Permit'),
        ];
        $canApply = auth()->user()?->citizen !== null && auth()->user()->can('create', App\Models\Permit::class);
    @endphp

    <div class="max-w-5xl mx-auto">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div class="text-start">
                <h1 class="text-2xl font-bold text-slate-900">
                    {{ __('My Permits') }}
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ __('Track the status and dates of your submitted permit applications.') }}
                </p>
            </div>

            @if ($canApply)
                <a href="{{ route('permits.create') }}"
                   class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    {{ __('Apply for a Permit') }}
                </a>
            @endif
        </div>

        @if ($permits->isEmpty())
            <x-empty-state :message="__('No permits yet.')">
                @if ($canApply)
                    <a href="{{ route('permits.create') }}"
                       class="inline-block rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                        {{ __('Apply for a Permit') }}
                    </a>
                @endif
            </x-empty-state>
        @else
            <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-start font-medium text-slate-700">
                                {{ __('Permit Type') }}
                            </th>
                            <th scope="col" class="px-4 py-3 text-start font-medium text-slate-700">
                                {{ __('Status') }}
                            </th>
                            <th scope="col" class="px-4 py-3 text-start font-medium text-slate-700">
                                {{ __('Issue Date') }}
                            </th>
                            <th scope="col" class="px-4 py-3 text-start font-medium text-slate-700">
                                {{ __('Expiry Date') }}
                            </th>
                            <th scope="col" class="px-4 py-3 text-end font-medium text-slate-700">
                                {{ __('Action') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($permits as $permit)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-900 text-start">
                                    {{ $typeLabels[$permit->type] ?? __(ucfirst($permit->type)) }}
                                </td>
                                <td class="px-4 py-3 text-start">
                                    <x-status-badge :status="$permit->status" />
                                </td>
                                <td class="px-4 py-3 text-slate-600 text-start">
                                    {{ $permit->issue_date?->format('Y-m-d') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-slate-600 text-start">
                                    {{ $permit->expiry_date?->format('Y-m-d') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <a href="{{ route('permits.show', $permit) }}"
                                       class="font-medium text-slate-900 underline hover:text-slate-700">
                                        {{ __('View Details') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $permits->links() }}
            </div>
        @endif
    </div>
@endsection