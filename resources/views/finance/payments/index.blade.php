@extends('layouts.app')

@section('title', __('Payments'))

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">{{ __('My Bills & Payments') }}</h1>
    </div>

    {{-- Unpaid Bills --}}
    <h2 class="text-lg font-semibold mb-3">{{ __('Unpaid Bills') }}</h2>

    @if ($unpaidBills->isEmpty())
        <p class="text-slate-500 mb-6">{{ __('No unpaid bills.') }}</p>
    @else
        <table class="w-full bg-white border rounded mb-8">
            <thead class="bg-slate-100 text-left">
                <tr>
                    <th class="p-3">{{ __('Type') }}</th>
                    <th class="p-3">{{ __('Amount') }}</th>
                    <th class="p-3">{{ __('Due date') }}</th>
                    <th class="p-3">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($unpaidBills as $bill)
                    <tr class="border-t">
                        <td class="p-3">{{ $bill->bill_type }}</td>
                        <td class="p-3">{{ number_format((float) $bill->amount, 2) }}</td>
                        <td class="p-3">{{ $bill->due_date?->format('Y-m-d') }}</td>
                        <td class="p-3">
                            <form method="POST" action="{{ route('payments.pay', $bill) }}" class="flex items-center gap-3">
                                @csrf
                                @if (auth()->user()->hasRole(['citizen']))
                                    <label class="text-sm text-slate-600">
                                        <input type="checkbox" name="simulate_decline" value="1">
                                        {{ __('Simulate decline') }}
                                    </label>
                                @endif
                                <button class="px-4 py-1.5 rounded bg-slate-900 text-white hover:bg-slate-800">
                                    {{ __('Pay Now') }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Payment History --}}
    <h2 class="text-lg font-semibold mb-3">{{ __('Payment History') }}</h2>

    @if ($payments->isEmpty())
        <p class="text-slate-500">{{ __('No payments yet.') }}</p>
    @else
        <table class="w-full bg-white border rounded">
            <thead class="bg-slate-100 text-left">
                <tr>
                    <th class="p-3">{{ __('Date') }}</th>
                    <th class="p-3">{{ __('Type') }}</th>
                    <th class="p-3">{{ __('Amount') }}</th>
                    <th class="p-3">{{ __('Status') }}</th>
                    <th class="p-3">{{ __('Receipt') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr class="border-t">
                        <td class="p-3">{{ $payment->date?->format('Y-m-d H:i') }}</td>
                        <td class="p-3">{{ $payment->payment_type }}</td>
                        <td class="p-3">{{ number_format((float) $payment->amount, 2) }}</td>
                        <td class="p-3">{{ $payment->status }}</td>
                        <td class="p-3">{{ $payment->receipt_number ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $payments->links() }}</div>
    @endif
@endsection