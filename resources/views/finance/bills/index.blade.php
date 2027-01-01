@extends('layouts.app')

@section('title', __('Bills'))

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">{{ __('Bills') }}</h1>

        @can('create', \App\Models\Bill::class)
            <a href="{{ route('finance.bills.create') }}"
               class="px-4 py-2 rounded bg-slate-900 text-white hover:bg-slate-800">
                {{ __('New Bill') }}
            </a>
        @endcan
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select name="status" class="border rounded px-3 py-2">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (['unpaid', 'paid', 'cancelled'] as $s)
                <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>

        <select name="bill_type" class="border rounded px-3 py-2">
            <option value="">{{ __('All types') }}</option>
            @foreach (['property_tax', 'water', 'electricity', 'waste', 'permit_fee'] as $t)
                <option value="{{ $t }}" @selected(($filters['bill_type'] ?? '') === $t)>{{ $t }}</option>
            @endforeach
        </select>

        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
               placeholder="{{ __('Citizen name or national ID') }}"
               class="border rounded px-3 py-2">

        <button class="px-4 py-2 rounded bg-slate-200 hover:bg-slate-300">{{ __('Filter') }}</button>
    </form>

    @if ($bills->isEmpty())
        <p class="text-slate-500">{{ __('No bills found.') }}</p>
    @else
        <table class="w-full bg-white border rounded">
            <thead class="bg-slate-100 text-left">
                <tr>
                    <th class="p-3">{{ __('Citizen') }}</th>
                    <th class="p-3">{{ __('Type') }}</th>
                    <th class="p-3">{{ __('Amount') }}</th>
                    <th class="p-3">{{ __('Due date') }}</th>
                    <th class="p-3">{{ __('Status') }}</th>
                    <th class="p-3">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bills as $bill)
                    <tr class="border-t">
                        <td class="p-3">{{ $bill->citizen?->user?->name }} ({{ $bill->citizen?->national_id }})</td>
                        <td class="p-3">{{ $bill->bill_type }}</td>
                        <td class="p-3">{{ number_format((float) $bill->amount, 2) }}</td>
                        <td class="p-3">{{ $bill->due_date?->format('Y-m-d') }}</td>
                        <td class="p-3">{{ $bill->status }}</td>
                        <td class="p-3 flex gap-2">
                            @if ($bill->isUnpaid())
                                @can('update', $bill)
                                    <a href="{{ route('finance.bills.edit', $bill) }}"
                                       class="text-blue-600 hover:underline">{{ __('Edit') }}</a>
                                @endcan
                                @can('cancel', $bill)
                                    <form method="POST" action="{{ route('finance.bills.cancel', $bill) }}"
                                          onsubmit="return confirm('{{ __('Cancel this bill?') }}')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="text-red-600 hover:underline">{{ __('Cancel') }}</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4">{{ $bills->links() }}</div>
    @endif
@endsection