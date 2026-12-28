@extends('layouts.app')

@section('title', __('Edit Bill'))

@section('content')
    <h1 class="text-2xl font-bold mb-6">{{ __('Edit Bill') }}</h1>

    <form method="POST" action="{{ route('finance.bills.update', $bill) }}"
          class="bg-white p-6 rounded border space-y-4 max-w-lg">
        @csrf
        @method('PUT')

        @include('finance.bills._form', ['bill' => $bill])

        <button class="px-4 py-2 rounded bg-slate-900 text-white hover:bg-slate-800">
            {{ __('Update') }}
        </button>
    </form>
@endsection